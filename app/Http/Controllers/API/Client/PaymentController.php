<?php

namespace App\Http\Controllers\API\Client;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Paiement de réservation
     */
    public function payReservation(Request $request): JsonResponse
    {
        $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'payment_method' => 'required|in:mtn,orange,bank_transfer',
            'phone_number' => 'required_if:payment_method,mtn,orange|string',
            'transaction_id' => 'nullable|string'
        ]);

        $reservation = Reservation::findOrFail($request->reservation_id);
        $user = Auth::user();

        // Vérifier que la réservation appartient à l'utilisateur
        if ($reservation->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Vérifier si la réservation n'est pas déjà payée
        if ($reservation->payment_status === 'paid') {
            return response()->json([
                'error' => 'Cette réservation est déjà payée'
            ], 400);
        }

        // Créer le paiement
        $payment = Payment::create([
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'amount' => $reservation->reservation_fee,
            'payment_method' => $request->payment_method,
            'phone_number' => $request->phone_number,
            'transaction_id' => $request->transaction_id ?? Str::uuid(),
            'status' => 'pending',
            'type' => 'reservation_fee'
        ]);

        // Simuler le traitement du paiement (à remplacer par intégration réelle)
        $this->processPayment($payment);

        return response()->json([
            'message' => 'Paiement initié avec succès',
            'payment' => $payment,
            'next_step' => $this->getNextStep($payment)
        ]);
    }

    /**
     * Paiement de location/achat
     */
    public function payProperty(Request $request): JsonResponse
    {
        $request->validate([
            'property_id' => 'required|exists:properties,id',
            'payment_method' => 'required|in:mtn,orange,bank_transfer',
            'phone_number' => 'required_if:payment_method,mtn,orange|string',
            'payment_type' => 'required|in:rent,deposit,full_payment'
        ]);

        $user = Auth::user();
        $property = $request->property_id;

        // Calculer le montant selon le type de paiement
        $amount = $this->calculatePaymentAmount($property, $request->payment_type);

        // Créer le paiement
        $payment = Payment::create([
            'user_id' => $user->id,
            'property_id' => $property,
            'amount' => $amount,
            'payment_method' => $request->payment_method,
            'phone_number' => $request->phone_number,
            'transaction_id' => Str::uuid(),
            'status' => 'pending',
            'type' => $request->payment_type
        ]);

        // Traiter le paiement
        $this->processPayment($payment);

        return response()->json([
            'message' => 'Paiement initié avec succès',
            'payment' => $payment,
            'next_step' => $this->getNextStep($payment)
        ]);
    }

    /**
     * Obtenir l'historique des paiements
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();
        
        $payments = $user->payments()
            ->with(['property', 'reservation'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'payments' => $payments
        ]);
    }

    /**
     * Obtenir les détails d'un paiement
     */
    public function show(Payment $payment): JsonResponse
    {
        $user = Auth::user();

        // Vérifier que le paiement appartient à l'utilisateur
        if ($payment->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $payment->load(['property', 'reservation', 'receipt']);

        return response()->json([
            'payment' => $payment
        ]);
    }

    /**
     * Vérifier le statut d'un paiement
     */
    public function checkStatus(Payment $payment): JsonResponse
    {
        $user = Auth::user();

        // Vérifier que le paiement appartient à l'utilisateur
        if ($payment->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Simuler la vérification du statut (à remplacer par intégration réelle)
        $this->checkPaymentStatus($payment);

        return response()->json([
            'payment' => $payment,
            'status' => $payment->status,
            'receipt_url' => $payment->receipt?->url
        ]);
    }

    /**
     * Télécharger un reçu
     */
    public function downloadReceipt(Payment $payment)
    {
        $user = Auth::user();

        // Vérifier que le paiement appartient à l'utilisateur
        if ($payment->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Vérifier que le paiement est complété
        if ($payment->status !== 'completed') {
            return response()->json([
                'error' => 'Aucun reçu disponible pour ce paiement'
            ], 400);
        }

        // Générer et retourner le reçu PDF (à implémenter)
        return response()->json([
            'message' => 'Fonctionnalité en cours de développement',
            'receipt_url' => $payment->receipt?->url
        ]);
    }

    /**
     * Traiter le paiement (simulation)
     */
    private function processPayment(Payment $payment): void
    {
        // Simuler le traitement pour MTN Mobile Money et Orange Money
        if (in_array($payment->payment_method, ['mtn', 'orange'])) {
            // Simuler un délai de traitement
            $payment->update([
                'status' => 'processing',
                'processed_at' => now()
            ]);

            // Simuler la complétion après 30 secondes (à remplacer par webhook réel)
            // Dans un environnement de production, vous attendriez le webhook du fournisseur de paiement
        } elseif ($payment->payment_method === 'bank_transfer') {
            $payment->update([
                'status' => 'pending',
                'processed_at' => now()
            ]);
        }
    }

    /**
     * Calculer le montant du paiement
     */
    private function calculatePaymentAmount($propertyId, $paymentType): int
    {
        // Logique de calcul à implémenter selon les tarifs
        $property = \App\Models\Property::find($propertyId);
        
        switch ($paymentType) {
            case 'rent':
                return $property->rent_price ?? 0;
            case 'deposit':
                return ($property->rent_price ?? 0) * 2; // 2 mois de loyer
            case 'full_payment':
                return $property->sale_price ?? 0;
            default:
                return 0;
        }
    }

    /**
     * Obtenir l'étape suivante
     */
    private function getNextStep(Payment $payment): string
    {
        switch ($payment->payment_method) {
            case 'mtn':
                return 'Veuillez composer *126# et suivre les instructions';
            case 'orange':
                return 'Veuillez composer #150# et suivre les instructions';
            case 'bank_transfer':
                return 'Veuillez effectuer le virement vers le compte indiqué';
            default:
                return 'Contactez le support pour plus d\'informations';
        }
    }

    /**
     * Vérifier le statut du paiement (simulation)
     */
    private function checkPaymentStatus(Payment $payment): void
    {
        // Simuler la vérification du statut
        // Dans un environnement de production, vous interrogeriez l'API du fournisseur de paiement
        if ($payment->status === 'processing' && $payment->created_at->diffInMinutes() > 1) {
            $payment->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);

            // Générer le reçu
            $this->generateReceipt($payment);
        }
    }

    /**
     * Générer un reçu
     */
    private function generateReceipt(Payment $payment): void
    {
        // Logique de génération du reçu à implémenter
        $payment->receipt()->create([
            'receipt_number' => 'REC-' . strtoupper(Str::random(8)),
            'url' => '/receipts/' . $payment->id . '.pdf',
            'generated_at' => now()
        ]);
    }
}
