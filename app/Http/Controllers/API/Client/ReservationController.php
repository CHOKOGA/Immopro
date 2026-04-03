<?php

namespace App\Http\Controllers\API\Client;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReservationController extends Controller
{
    /**
     * Créer une réservation
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'property_id' => 'required|exists:properties,id',
            'message' => 'nullable|string|max:500'
        ]);

        $property = Property::findOrFail($request->property_id);
        $user = Auth::user();

        // Vérifier si le bien est disponible
        if (!$property->is_available) {
            return response()->json([
                'error' => 'Ce bien n\'est pas disponible'
            ], 400);
        }

        // Vérifier si l'utilisateur n'a pas déjà une réservation active
        $existingReservation = Reservation::where('user_id', $user->id)
            ->where('property_id', $property->id)
            ->where('status', 'active')
            ->first();

        if ($existingReservation) {
            return response()->json([
                'error' => 'Vous avez déjà une réservation active pour ce bien'
            ], 400);
        }

        // Créer la réservation (72h de validité)
        $reservation = Reservation::create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'status' => 'active',
            'expires_at' => Carbon::now()->addHours(72),
            'message' => $request->message,
            'reservation_fee' => config('immo.reservation_fee', 5000), // 5000 FCFA
        ]);

        // Marquer le bien comme réservé
        $property->update(['is_available' => false]);

        return response()->json([
            'message' => 'Réservation créée avec succès',
            'reservation' => $reservation->load(['property', 'user']),
            'expires_at' => $reservation->expires_at->diffForHumans()
        ]);
    }

    /**
     * Annuler une réservation
     */
    public function cancel(Reservation $reservation): JsonResponse
    {
        $user = Auth::user();

        // Vérifier que la réservation appartient à l'utilisateur
        if ($reservation->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Vérifier que la réservation est encore annulable
        if ($reservation->status !== 'active') {
            return response()->json([
                'error' => 'Cette réservation ne peut plus être annulée'
            ], 400);
        }

        // Annuler la réservation
        $reservation->update(['status' => 'cancelled']);

        // Remettre le bien comme disponible
        $reservation->property->update(['is_available' => true]);

        return response()->json([
            'message' => 'Réservation annulée avec succès'
        ]);
    }

    /**
     * Planifier une visite
     */
    public function scheduleVisit(Request $request, Reservation $reservation): JsonResponse
    {
        $request->validate([
            'visit_date' => 'required|date|after:now',
            'visit_time' => 'required|string',
            'message' => 'nullable|string|max:500'
        ]);

        $user = Auth::user();

        // Vérifier que la réservation appartient à l'utilisateur
        if ($reservation->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Créer le planning de visite
        $visit = $reservation->visits()->create([
            'visit_date' => $request->visit_date,
            'visit_time' => $request->visit_time,
            'message' => $request->message,
            'status' => 'scheduled'
        ]);

        // Notifier le propriétaire (à implémenter)

        return response()->json([
            'message' => 'Visite planifiée avec succès',
            'visit' => $visit
        ]);
    }

    /**
     * Obtenir les réservations de l'utilisateur
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();
        
        $reservations = $user->reservations()
            ->with(['property', 'visits'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'reservations' => $reservations
        ]);
    }

    /**
     * Obtenir les détails d'une réservation
     */
    public function show(Reservation $reservation): JsonResponse
    {
        $user = Auth::user();

        // Vérifier que la réservation appartient à l'utilisateur
        if ($reservation->user_id !== $user->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $reservation->load(['property', 'user', 'visits', 'payments']);

        // Calculer le temps restant
        $timeRemaining = null;
        if ($reservation->status === 'active' && $reservation->expires_at) {
            $timeRemaining = $reservation->expires_at->diffForHumans();
        }

        return response()->json([
            'reservation' => $reservation,
            'time_remaining' => $timeRemaining
        ]);
    }
}
