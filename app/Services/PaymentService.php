<?php

namespace App\Services\Payment;

use App\Models\EscrowAccount;
use App\Models\PaymentCommission;
use App\Models\PaymentInstallment;
use App\Models\PaymentInstallmentPlan;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhook;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Reservation\ReservationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrateur principal des paiements.
 * Gère l'initiation, la finalisation, les remboursements,
 * les commissions, l'escrow et les reçus PDF.
 */
class PaymentService
{
    // Taux de commission plateforme par défaut par type de transaction
    private const DEFAULT_COMMISSION_RATES = [
        'sale' => 0.030, // 3% pour les ventes
        'rent' => 0.050, // 5% pour les locations (premier mois)
    ];

    public function __construct(
        private readonly PaymentGatewayFactory $gatewayFactory,
        private readonly ReceiptService        $receiptService,
        private readonly ReservationService    $reservationService,
    ) {}

    // =========================================================================
    // INITIATION DE PAIEMENT
    // =========================================================================

    /**
     * Initie un paiement complet ou un acompte.
     *
     * @throws ValidationException
     */
    public function initiatePayment(
        Reservation $reservation,
        string      $provider,
        float       $amount,
        User        $payer,
        array       $options = []
    ): array {
        $this->assertReservationIsActive($reservation, $payer);

        return DB::transaction(function () use ($reservation, $provider, $amount, $payer, $options) {
            $gateway = $this->gatewayFactory->make($provider);

            // Calculer la commission et le montant net
            $listingType    = $reservation->property->listing_type;
            $commissionRate = config("payment.commission_rates.{$listingType}", self::DEFAULT_COMMISSION_RATES[$listingType]);
            $platformFee    = round($amount * $commissionRate, 2);
            $netAmount      = $amount - $platformFee;

            // Créer la transaction
            $transaction = PaymentTransaction::create([
                'reservation_id' => $reservation->id,
                'payer_id'       => $payer->id,
                'payee_id'       => $reservation->property->owner_id,
                'amount'         => $amount,
                'platform_fee'   => $platformFee,
                'net_amount'     => $netAmount,
                'currency'       => $reservation->currency,
                'provider'       => $provider,
                'type'           => $options['type'] ?? PaymentTransaction::TYPE_FULL_PAYMENT,
                'status'         => PaymentTransaction::STATUS_PENDING,
                'metadata'       => $options,
            ]);

            // Initier le paiement auprès du provider
            $result = $gateway->initiate($transaction, $options);

            if ($result->status === 'failed') {
                $transaction->markFailed($result->errorMessage ?? 'Échec provider');
                throw ValidationException::withMessages([
                    'payment' => $result->errorMessage ?? 'Le paiement a échoué. Veuillez réessayer.',
                ]);
            }

            // Mettre à jour la transaction avec la réponse du provider
            $transaction->update([
                'status'             => $result->status === 'completed'
                    ? PaymentTransaction::STATUS_COMPLETED
                    : PaymentTransaction::STATUS_PROCESSING,
                'provider_reference' => $result->providerRef,
                'provider_metadata'  => $result->metadata,
                'completed_at'       => $result->status === 'completed' ? now() : null,
            ]);

            // Si paiement immédiatement confirmé (ex: Bank Transfer ou test)
            if ($result->status === 'completed') {
                $this->finalizePayment($transaction);
            }

            return [
                'transaction'  => $transaction,
                'status'       => $result->status,
                'redirect_url' => $result->redirectUrl,
                'bank_details' => $provider === 'bank_transfer' ? $result->metadata : null,
            ];
        });
    }

    // =========================================================================
    // PAIEMENT FRACTIONNÉ
    // =========================================================================

    /**
     * Crée un plan de paiement fractionné (2 ou 3 versements).
     *
     * @throws ValidationException
     */
    public function createInstallmentPlan(
        Reservation $reservation,
        int         $installments,
        User        $buyer
    ): PaymentInstallmentPlan {
        if (! in_array($installments, [2, 3])) {
            throw ValidationException::withMessages([
                'installments' => 'Le paiement fractionné accepte 2 ou 3 versements uniquement.',
            ]);
        }

        $totalAmount = $reservation->property_price;
        $baseAmount  = round($totalAmount / $installments, 2);
        // Le dernier versement absorbe l'arrondi
        $lastAmount  = $totalAmount - ($baseAmount * ($installments - 1));

        return DB::transaction(function () use ($reservation, $installments, $buyer, $totalAmount, $baseAmount, $lastAmount) {
            $plan = PaymentInstallmentPlan::create([
                'reservation_id'     => $reservation->id,
                'created_by'         => $buyer->id,
                'total_installments' => $installments,
                'total_amount'       => $totalAmount,
                'currency'           => $reservation->currency,
            ]);

            // Premier versement immédiat, les autres espacés de 30 jours
            for ($i = 1; $i <= $installments; $i++) {
                PaymentInstallment::create([
                    'plan_id'             => $plan->id,
                    'installment_number'  => $i,
                    'amount'              => $i === $installments ? $lastAmount : $baseAmount,
                    'currency'            => $reservation->currency,
                    'due_date'            => now()->addDays(($i - 1) * 30),
                    'status'              => 'pending',
                ]);
            }

            return $plan->load('installments');
        });
    }

    // =========================================================================
    // FINALISATION (appelé par webhook ou manuellement)
    // =========================================================================

    /**
     * Finalise une transaction complétée : escrow, commission, reçu, réservation.
     */
    public function finalizePayment(PaymentTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $reservation = $transaction->reservation;

            // Créer l'entrée de commission
            PaymentCommission::create([
                'transaction_id'    => $transaction->id,
                'property_id'       => $reservation->property_id,
                'base_amount'       => $transaction->amount,
                'rate'              => $transaction->platform_fee / $transaction->amount,
                'commission_amount' => $transaction->platform_fee,
                'currency'          => $transaction->currency,
                'type'              => 'platform',
                'status'            => 'pending',
            ]);

            // Générer le reçu PDF en arrière-plan
            dispatch(fn() => $this->receiptService->generate($transaction))->afterCommit();

            // Si paiement total → finaliser la réservation
            $isFullPayment = $transaction->type === PaymentTransaction::TYPE_FULL_PAYMENT
                || $this->isInstallmentFullyPaid($reservation);

            if ($isFullPayment) {
                $this->reservationService->complete($reservation, $transaction->payer);
            }
        });
    }

    // =========================================================================
    // REMBOURSEMENTS
    // =========================================================================

    /**
     * Initie un remboursement complet ou partiel.
     *
     * @throws ValidationException
     */
    public function refund(
        PaymentTransaction $transaction,
        User               $requestedBy,
        float              $amount,
        string             $reason
    ): PaymentTransaction {
        if ($transaction->status !== PaymentTransaction::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'transaction' => 'Seule une transaction complétée peut être remboursée.',
            ]);
        }

        if ($amount > $transaction->amount) {
            throw ValidationException::withMessages([
                'amount' => "Le montant du remboursement ({$amount}) dépasse le montant de la transaction ({$transaction->amount}).",
            ]);
        }

        return DB::transaction(function () use ($transaction, $requestedBy, $amount, $reason) {
            $gateway = $this->gatewayFactory->make($transaction->provider);
            $result  = $gateway->refund($transaction, $amount);

            // Créer une transaction de remboursement liée
            $refundTx = PaymentTransaction::create([
                'reservation_id' => $transaction->reservation_id,
                'payer_id'       => $transaction->payee_id, // inversé : plateforme → acheteur
                'payee_id'       => $transaction->payer_id,
                'processed_by'   => $requestedBy->id,
                'amount'         => $amount,
                'platform_fee'   => 0,
                'net_amount'     => $amount,
                'currency'       => $transaction->currency,
                'provider'       => $transaction->provider,
                'type'           => PaymentTransaction::TYPE_REFUND,
                'status'         => $result->success
                    ? PaymentTransaction::STATUS_COMPLETED
                    : PaymentTransaction::STATUS_FAILED,
                'provider_reference' => $result->providerRef,
                'metadata'       => ['original_transaction_id' => $transaction->id, 'reason' => $reason],
            ]);

            if ($result->success) {
                $transaction->update(['status' => PaymentTransaction::STATUS_REFUNDED]);
            }

            return $refundTx;
        });
    }

    // =========================================================================
    // ESCROW
    // =========================================================================

    /**
     * Crée un compte escrow pour une réservation.
     */
    public function createEscrow(Reservation $reservation, User $buyer): EscrowAccount
    {
        return EscrowAccount::create([
            'reservation_id'    => $reservation->id,
            'buyer_id'          => $buyer->id,
            'seller_id'         => $reservation->property->owner_id,
            'amount'            => $reservation->property_price,
            'currency'          => $reservation->currency,
            'status'            => 'funded',
            'funded_at'         => now(),
            'release_conditions'=> 'Signature de l\'acte de vente définitif et enregistrement au cadastre.',
        ]);
    }

    /**
     * Libère les fonds de l'escrow vers le vendeur.
     *
     * @throws ValidationException
     */
    public function releaseEscrow(EscrowAccount $escrow, User $releasedBy, float $amount): void
    {
        if (! in_array($escrow->status, ['funded', 'partially_released'])) {
            throw ValidationException::withMessages([
                'escrow' => 'Cet escrow ne peut pas être libéré dans son état actuel.',
            ]);
        }

        DB::transaction(function () use ($escrow, $releasedBy, $amount) {
            $newAmountReleased = $escrow->amount_released + $amount;
            $isFullRelease     = $newAmountReleased >= $escrow->amount;

            $escrow->update([
                'amount_released'             => $newAmountReleased,
                'status'                      => $isFullRelease ? 'released' : 'partially_released',
                'released_at'                 => $isFullRelease ? now() : null,
                'release_conditions_met_at'   => now(),
                'released_by'                 => $releasedBy->id,
            ]);

            // Créer une transaction de libération
            PaymentTransaction::create([
                'reservation_id' => $escrow->reservation_id,
                'payer_id'       => $escrow->buyer_id,
                'payee_id'       => $escrow->seller_id,
                'processed_by'   => $releasedBy->id,
                'amount'         => $amount,
                'platform_fee'   => 0,
                'net_amount'     => $amount,
                'currency'       => $escrow->currency,
                'provider'       => 'escrow',
                'type'           => PaymentTransaction::TYPE_ESCROW_RELEASE,
                'status'         => PaymentTransaction::STATUS_COMPLETED,
                'completed_at'   => now(),
            ]);
        });
    }

    // =========================================================================
    // WEBHOOKS
    // =========================================================================

    /**
     * Traite un webhook entrant de provider.
     * Vérifie la signature HMAC, déduplique et met à jour la transaction.
     */
    public function processWebhook(
        string $provider,
        array  $payload,
        string $rawPayload,
        string $signature
    ): void {
        $gateway = $this->gatewayFactory->make($provider);

        // Vérification HMAC
        $isValid = $gateway->verifyWebhookSignature($rawPayload, $signature);

        // Déduplication par provider_event_id
        $eventId = $payload['id'] ?? $payload['externalId'] ?? null;

        $webhook = PaymentWebhook::create([
            'provider'          => $provider,
            'event_type'        => $payload['type'] ?? 'unknown',
            'provider_event_id' => $eventId,
            'payload'           => $payload,
            'signature'         => $signature,
            'signature_valid'   => $isValid,
            'processing_status' => 'received',
        ]);

        if (! $isValid) {
            $webhook->update(['processing_status' => 'ignored']);
            Log::warning("Webhook signature invalide de {$provider}");
            return;
        }

        // Dispatch du job de traitement asynchrone
        dispatch(fn() => $this->handleWebhookEvent($webhook, $payload, $provider))
            ->afterCommit();
    }

    /**
     * Traite l'événement webhook de manière idempotente.
     */
    private function handleWebhookEvent(PaymentWebhook $webhook, array $payload, string $provider): void
    {
        try {
            $webhook->update(['processing_status' => 'processing']);

            // Retrouver la transaction par référence externe
            $providerRef = $payload['financialTransactionId']
                ?? $payload['externalId']
                ?? $payload['reference']
                ?? null;

            if (! $providerRef) {
                $webhook->update(['processing_status' => 'ignored']);
                return;
            }

            $transaction = PaymentTransaction::where('provider_reference', $providerRef)
                ->orWhere('reference', $providerRef)
                ->first();

            if (! $transaction) {
                $webhook->update([
                    'processing_status' => 'failed',
                    'processing_error'  => "Transaction introuvable pour la référence: {$providerRef}",
                ]);
                return;
            }

            // Ne pas retraiter une transaction déjà complétée
            if ($transaction->status === PaymentTransaction::STATUS_COMPLETED) {
                $webhook->update(['processing_status' => 'ignored', 'transaction_id' => $transaction->id]);
                return;
            }

            $status = $payload['status'] ?? 'FAILED';
            $isSuccess = in_array($status, ['SUCCESSFUL', 'SUCCESS', 'APPROVED']);

            if ($isSuccess) {
                $transaction->markCompleted($providerRef, $payload);
                $this->finalizePayment($transaction);
            } else {
                $transaction->markFailed($payload['reason'] ?? 'Webhook: paiement échoué', $status);
            }

            $webhook->update(['processing_status' => 'processed', 'transaction_id' => $transaction->id]);

        } catch (\Throwable $e) {
            Log::error("Traitement webhook échoué: " . $e->getMessage());
            $webhook->update([
                'processing_status' => 'failed',
                'processing_error'  => $e->getMessage(),
                'retry_count'       => $webhook->retry_count + 1,
            ]);
        }
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    private function assertReservationIsActive(Reservation $reservation, User $buyer): void
    {
        if ($reservation->status !== 'active') {
            throw ValidationException::withMessages([
                'reservation' => "Cette réservation n'est plus active.",
            ]);
        }

        if ($reservation->buyer_id !== $buyer->id) {
            throw ValidationException::withMessages([
                'reservation' => "Vous n'êtes pas autorisé à payer cette réservation.",
            ]);
        }
    }

    private function isInstallmentFullyPaid(Reservation $reservation): bool
    {
        $plan = PaymentInstallmentPlan::where('reservation_id', $reservation->id)->first();
        return $plan && $plan->status === 'completed';
    }
}


/**
 * Factory des gateways de paiement.
 * Instancie le bon driver selon le provider.
 */
class PaymentGatewayFactory
{
    public function make(string $provider): PaymentGatewayInterface
    {
        return match ($provider) {
            'mtn_momo'      => new MtnMomoGateway(),
            'orange_money'  => new OrangeMoneyGateway(),
            'bank_transfer' => new BankTransferGateway(),
            default         => throw new \InvalidArgumentException("Provider de paiement inconnu: {$provider}"),
        };
    }
}
