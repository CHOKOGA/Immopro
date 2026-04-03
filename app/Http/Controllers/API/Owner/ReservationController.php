<?php

namespace App\Http\Controllers\API\Owner;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\VisitScheduled;

class ReservationController extends Controller
{
    /**
     * Afficher les réservations du propriétaire
     */
    public function index(): JsonResponse
    {
        $owner = Auth::user();
        
        $reservations = Reservation::whereHas('property', function($query) use ($owner) {
                $query->where('owner_id', $owner->id);
            })
            ->with(['user', 'property', 'visits'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'reservations' => $reservations
        ]);
    }

    /**
     * Accepter une réservation
     */
    public function accept(Reservation $reservation): JsonResponse
    {
        $owner = Auth::user();

        // Vérifier que la réservation est pour une propriété du propriétaire
        if ($reservation->property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Vérifier que la réservation est active
        if ($reservation->status !== 'active') {
            return response()->json([
                'error' => 'Cette réservation n\'est plus active'
            ], 400);
        }

        $reservation->update(['status' => 'accepted']);

        // Notifier le client (à implémenter)

        return response()->json([
            'message' => 'Réservation acceptée avec succès',
            'reservation' => $reservation->load(['user', 'property'])
        ]);
    }

    /**
     * Refuser une réservation
     */
    public function reject(Request $request, Reservation $reservation): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $owner = Auth::user();

        // Vérifier que la réservation est pour une propriété du propriétaire
        if ($reservation->property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Vérifier que la réservation est active
        if ($reservation->status !== 'active') {
            return response()->json([
                'error' => 'Cette réservation n\'est plus active'
            ], 400);
        }

        $reservation->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason
        ]);

        // Remettre la propriété comme disponible
        $reservation->property->update(['is_available' => true]);

        // Notifier le client (à implémenter)

        return response()->json([
            'message' => 'Réservation refusée avec succès',
            'reservation' => $reservation->load(['user', 'property'])
        ]);
    }

    /**
     * Gérer les visites
     */
    public function manageVisits(Reservation $reservation): JsonResponse
    {
        $owner = Auth::user();

        // Vérifier que la réservation est pour une propriété du propriétaire
        if ($reservation->property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $visits = $reservation->visits()->with(['user'])->get();

        return response()->json([
            'visits' => $visits
        ]);
    }

    /**
     * Accepter une visite
     */
    public function acceptVisit(Request $request, $visitId): JsonResponse
    {
        $request->validate([
            'proposed_date' => 'required|date|after:now',
            'proposed_time' => 'required|string',
            'message' => 'nullable|string|max:500'
        ]);

        $owner = Auth::user();
        $visit = \App\Models\Visit::findOrFail($visitId);

        // Vérifier que la visite est pour une propriété du propriétaire
        if ($visit->reservation->property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $visit->update([
            'status' => 'confirmed',
            'proposed_date' => $request->proposed_date,
            'proposed_time' => $request->proposed_time,
            'owner_message' => $request->message
        ]);

        // Envoyer un email de confirmation au client
        try {
            Mail::to($visit->user->email)->send(new VisitScheduled($visit));
        } catch (\Exception $e) {
            // Log l'erreur mais continuer
        }

        return response()->json([
            'message' => 'Visite confirmée avec succès',
            'visit' => $visit->load(['user', 'reservation'])
        ]);
    }

    /**
     * Refuser une visite
     */
    public function rejectVisit(Request $request, $visitId): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $owner = Auth::user();
        $visit = \App\Models\Visit::findOrFail($visitId);

        // Vérifier que la visite est pour une propriété du propriétaire
        if ($visit->reservation->property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $visit->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason
        ]);

        // Notifier le client (à implémenter)

        return response()->json([
            'message' => 'Visite refusée',
            'visit' => $visit
        ]);
    }

    /**
     * Obtenir le calendrier des visites
     */
    public function calendar(Request $request): JsonResponse
    {
        $owner = Auth::user();
        $month = $request->input('month', date('Y-m'));
        
        $visits = \App\Models\Visit::whereHas('reservation', function($query) use ($owner) {
                $query->whereHas('property', function($query) use ($owner) {
                    $query->where('owner_id', $owner->id);
                });
            })
            ->whereMonth('visit_date', date('m', strtotime($month)))
            ->whereYear('visit_date', date('Y', strtotime($month)))
            ->with(['user', 'reservation.property'])
            ->orderBy('visit_date')
            ->orderBy('visit_time')
            ->get();

        return response()->json([
            'visits' => $visits
        ]);
    }

    /**
     * Obtenir les statistiques des réservations
     */
    public function stats(): JsonResponse
    {
        $owner = Auth::user();
        
        $reservations = Reservation::whereHas('property', function($query) use ($owner) {
                $query->where('owner_id', $owner->id);
            });

        $stats = [
            'total' => $reservations->count(),
            'pending' => $reservations->where('status', 'active')->count(),
            'accepted' => $reservations->where('status', 'accepted')->count(),
            'rejected' => $reservations->where('status', 'rejected')->count(),
            'cancelled' => $reservations->where('status', 'cancelled')->count(),
            'this_month' => $reservations->whereMonth('created_at', date('m'))->count(),
            'conversion_rate' => $this->calculateConversionRate($reservations)
        ];

        return response()->json([
            'stats' => $stats
        ]);
    }

    /**
     * Calculer le taux de conversion
     */
    private function calculateConversionRate($reservations): float
    {
        $total = $reservations->count();
        if ($total === 0) return 0;

        $accepted = $reservations->whereIn('status', ['accepted', 'completed'])->count();
        return round(($accepted / $total) * 100, 2);
    }

    /**
     * Exporter les réservations
     */
    public function export(Request $request): JsonResponse
    {
        $owner = Auth::user();
        $format = $request->input('format', 'csv');
        
        $reservations = Reservation::whereHas('property', function($query) use ($owner) {
                $query->where('owner_id', $owner->id);
            })
            ->with(['user', 'property'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Logique d'exportation à implémenter selon le format
        switch ($format) {
            case 'csv':
                $this->exportToCSV($reservations);
                break;
            case 'excel':
                $this->exportToExcel($reservations);
                break;
            case 'pdf':
                $this->exportToPDF($reservations);
                break;
        }

        return response()->json([
            'message' => 'Exportation en cours de développement',
            'format' => $format,
            'count' => $reservations->count()
        ]);
    }

    /**
     * Exporter en CSV
     */
    private function exportToCSV($reservations): void
    {
        // Implémentation de l'exportation CSV à faire
    }

    /**
     * Exporter en Excel
     */
    private function exportToExcel($reservations): void
    {
        // Implémentation de l'exportation Excel à faire
    }

    /**
     * Exporter en PDF
     */
    private function exportToPDF($reservations): void
    {
        // Implémentation de l'exportation PDF à faire
    }
}
