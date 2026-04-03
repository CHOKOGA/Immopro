<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EscrowAccount;
use App\Models\PaymentTransaction;
use App\Models\Reservation;
use App\Services\Payment\ExportService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Contrôleur REST — Paiements Fintech (Module 6).
 */
class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly ReceiptService $receiptService,
        private readonly ExportService  $exportService,
    ) {}

    // =========================================================================
    // POST /api/v1/reservations/{reservation}/pay
    // =========================================================================

    /**
     * Initie un paiement pour une réservation.
     * Supporte MTN MoMo, Orange Money et virement bancaire.
     *
     * @response 200 { data: { transaction, status, redirect_url?, bank_details? } }
     */
    public function initiate(Request $request, Reservation $reservation): JsonResponse
    {
        $request->validate([
            'provider'     => 'required|in:mtn_momo,orange_money,bank_transfer',
            'amount'       => 'required|numeric|min:1000',
            'phone_number' => 'required_if:provider,mtn_momo,orange_money|nullable|string|regex:/^\+[1-9]\d{7,14}$/',
            'type'         => 'sometimes|in:full_payment,deposit',
        ]);

        $result = $this->paymentService->initiatePayment(
            $reservation,
            $request->input('provider'),
            $request->float('amount'),
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => match ($request->input('provider')) {
                'mtn_momo'      => 'Demande de paiement envoyée. Validez le push USSD sur votre téléphone.',
                'orange_money'  => 'Redirection vers Orange Money.',
                'bank_transfer' => 'Instructions de virement générées. Effectuez le virement dans les 72h.',
                default         => 'Paiement initié.',
            },
            'data'    => [
                'transaction_id' => $result['transaction']->id,
                'reference'      => $result['transaction']->reference,
                'status'         => $result['status'],
                'redirect_url'   => $result['redirect_url'],
                'bank_details'   => $result['bank_details'],
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/transactions/{transaction}/status
    // =========================================================================

    /**
     * Vérifie le statut d'une transaction (polling pour Mobile Money).
     *
     * @response 200 { data: { status, completed_at? } }
     */
    public function checkStatus(PaymentTransaction $transaction): JsonResponse
    {
        $user = auth()->user();

        abort_if(
            $transaction->payer_id !== $user->id && ! $user->hasRole('admin'),
            403
        );

        // Pour Mobile Money : interroger le provider en temps réel
        if (in_array($transaction->provider, ['mtn_momo', 'orange_money'])
            && $transaction->status === PaymentTransaction::STATUS_PROCESSING
        ) {
            $gateway = app(\App\Services\Payment\PaymentGatewayFactory::class)->make($transaction->provider);
            $result  = $gateway->checkStatus($transaction);

            if ($result->status === 'completed') {
                $transaction->markCompleted($result->providerRef ?? '', $result->metadata);
                $this->paymentService->finalizePayment($transaction);
            } elseif ($result->status === 'failed') {
                $transaction->markFailed($result->errorMessage ?? 'Paiement refusé');
            }

            $transaction->refresh();
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'           => $transaction->id,
                'status'       => $transaction->status,
                'completed_at' => $transaction->completed_at?->toIso8601String(),
                'failure_reason'=> $transaction->failure_reason,
                'can_retry'    => $transaction->can_retry,
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/transactions/{transaction}/receipt
    // =========================================================================

    /**
     * Retourne l'URL signée du reçu PDF (valide 15 min).
     *
     * @response 200 { data: { url, expires_at } }
     */
    public function receipt(PaymentTransaction $transaction): JsonResponse
    {
        $user = auth()->user();
        abort_if(
            $transaction->payer_id !== $user->id
            && $transaction->payee_id !== $user->id
            && ! $user->hasRole('admin'),
            403
        );

        abort_if($transaction->status !== PaymentTransaction::STATUS_COMPLETED, 422, 'Transaction non complétée.');

        $url = $this->receiptService->getReceiptUrl($transaction);

        return response()->json([
            'success' => true,
            'data'    => [
                'url'        => $url,
                'expires_at' => now()->addMinutes(15)->toIso8601String(),
            ],
        ]);
    }

    // =========================================================================
    // POST /api/v1/transactions/{transaction}/refund
    // =========================================================================

    /**
     * Initie un remboursement (admin uniquement).
     *
     * @response 200 { data: PaymentTransaction }
     */
    public function refund(Request $request, PaymentTransaction $transaction): JsonResponse
    {
        $this->authorize('refund', $transaction);

        $request->validate([
            'amount' => 'required|numeric|min:1|max:' . $transaction->amount,
            'reason' => 'required|string|min:10|max:1000',
        ]);

        $refundTx = $this->paymentService->refund(
            $transaction,
            $request->user(),
            $request->float('amount'),
            $request->input('reason')
        );

        return response()->json([
            'success' => true,
            'message' => 'Remboursement initié.',
            'data'    => $refundTx,
        ]);
    }

    // =========================================================================
    // POST /api/v1/reservations/{reservation}/installment-plan
    // =========================================================================

    /**
     * Crée un plan de paiement fractionné (2 ou 3 versements).
     *
     * @response 201 { data: InstallmentPlan }
     */
    public function createInstallmentPlan(Request $request, Reservation $reservation): JsonResponse
    {
        $request->validate(['installments' => 'required|integer|in:2,3']);

        $plan = $this->paymentService->createInstallmentPlan(
            $reservation,
            $request->integer('installments'),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data'    => $plan,
        ], 201);
    }

    // =========================================================================
    // POST /api/v1/reservations/{reservation}/escrow
    // =========================================================================

    /**
     * Crée un compte escrow pour une réservation.
     *
     * @response 201 { data: EscrowAccount }
     */
    public function createEscrow(Reservation $reservation): JsonResponse
    {
        $escrow = $this->paymentService->createEscrow($reservation, auth()->user());

        return response()->json([
            'success' => true,
            'message' => 'Compte séquestre créé. Les fonds seront libérés après signature de l\'acte.',
            'data'    => $escrow,
        ], 201);
    }

    /**
     * Libère les fonds de l'escrow vers le vendeur (admin uniquement).
     *
     * @response 200 { message }
     */
    public function releaseEscrow(Request $request, EscrowAccount $escrow): JsonResponse
    {
        $this->authorize('admin', $escrow);

        $request->validate([
            'amount' => 'required|numeric|min:1|max:' . $escrow->amount_pending,
        ]);

        $this->paymentService->releaseEscrow($escrow, $request->user(), $request->float('amount'));

        return response()->json([
            'success' => true,
            'message' => "Fonds de {$request->float('amount')} {$escrow->currency} libérés.",
        ]);
    }

    // =========================================================================
    // Webhooks (endpoints publics — pas d'auth Sanctum)
    // =========================================================================

    /**
     * POST /api/v1/webhooks/mtn-momo — Reçoit les notifications MTN MoMo.
     */
    public function webhookMtn(Request $request): Response
    {
        $this->paymentService->processWebhook(
            'mtn_momo',
            $request->all(),
            $request->getContent(),
            $request->header('X-Callback-Signature', '')
        );
        return response('OK', 200);
    }

    /**
     * POST /api/v1/webhooks/orange-money — Reçoit les notifications Orange Money.
     */
    public function webhookOrange(Request $request): Response
    {
        $this->paymentService->processWebhook(
            'orange_money',
            $request->all(),
            $request->getContent(),
            $request->header('X-Orange-Signature', '')
        );
        return response('OK', 200);
    }

    // =========================================================================
    // Export comptable (admin)
    // =========================================================================

    /**
     * GET /api/v1/admin/payments/export — Export CSV des transactions.
     */
    public function export(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $this->authorize('admin-only');

        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $filepath = $this->exportService->exportCsv(
            \Carbon\Carbon::parse($request->input('from')),
            \Carbon\Carbon::parse($request->input('to')),
            $request->only(['provider', 'type'])
        );

        return response()->download($filepath, 'export_paiements.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend();
    }

    /**
     * GET /api/v1/admin/payments/stats — Statistiques de revenus.
     */
    public function revenueStats(Request $request): JsonResponse
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $stats = $this->exportService->getRevenueStats(
            \Carbon\Carbon::parse($request->input('from')),
            \Carbon\Carbon::parse($request->input('to'))
        );

        return response()->json(['success' => true, 'data' => $stats]);
    }
}
