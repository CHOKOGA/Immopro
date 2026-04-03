<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\PropertyVisit;
use App\Services\Reservation\ReservationService;
use App\Services\Reservation\VisitService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Réservations (Module 5).
 */
class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    // =========================================================================
    // POST /api/v1/properties/{property}/reserve
    // =========================================================================

    /**
     * Crée une réservation 72h et bloque le bien.
     *
     * @response 201 { data: Reservation }
     */
    public function store(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'deposit_amount'   => 'sometimes|numeric|min:0',
            'buyer_conditions' => 'sometimes|string|max:2000',
        ]);

        $reservation = $this->reservationService->create(
            $property,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => "Bien réservé jusqu'au " . $reservation->expires_at->format('d/m/Y à H:i') . '.',
            'data'    => [
                'id'                => $reservation->id,
                'reference'         => $reservation->reference,
                'status'            => $reservation->status,
                'expires_at'        => $reservation->expires_at->toIso8601String(),
                'remaining_seconds' => $reservation->remaining_seconds,
                'property_price'    => $reservation->property_price,
                'currency'          => $reservation->currency,
            ],
        ], 201);
    }

    // =========================================================================
    // DELETE /api/v1/reservations/{reservation}
    // =========================================================================

    /**
     * Annule une réservation active.
     *
     * @response 200 { message }
     */
    public function cancel(Request $request, Reservation $reservation): JsonResponse
    {
        $request->validate(['reason' => 'sometimes|string|max:500']);

        $this->reservationService->cancel(
            $reservation,
            $request->user(),
            $request->input('reason', '')
        );

        return response()->json([
            'success' => true,
            'message' => 'Réservation annulée. Le bien est de nouveau disponible.',
        ]);
    }

    // =========================================================================
    // GET /api/v1/reservations/{reservation}
    // =========================================================================

    /**
     * Détail d'une réservation avec compte à rebours.
     *
     * @response 200 { data: ReservationDetail }
     */
    public function show(Reservation $reservation): JsonResponse
    {
        $user = auth()->user();

        // Acheteur et propriétaire peuvent voir la réservation
        $canView = $reservation->buyer_id === $user->id
            || $reservation->property->owner_id === $user->id
            || $user->hasRole('admin');

        abort_if(! $canView, 403);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                => $reservation->id,
                'reference'         => $reservation->reference,
                'status'            => $reservation->status,
                'expires_at'        => $reservation->expires_at->toIso8601String(),
                'remaining_seconds' => $reservation->remaining_seconds,
                'expiration_pct'    => $reservation->expiration_pct,
                'property'          => $reservation->property->only(['id', 'title', 'slug', 'city', 'cover_image_url']),
                'buyer'             => $reservation->buyer->only(['id', 'first_name', 'last_name']),
                'property_price'    => $reservation->property_price,
                'deposit_amount'    => $reservation->deposit_amount,
                'currency'          => $reservation->currency,
                'buyer_conditions'  => $reservation->buyer_conditions,
                'visits'            => $reservation->visits()->upcoming()->get(),
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/buyer/reservations
    // =========================================================================

    /**
     * Liste les réservations de l'acheteur connecté.
     */
    public function myReservations(): JsonResponse
    {
        $reservations = Reservation::where('buyer_id', auth()->id())
            ->with('property:id,title,slug,city,cover_image_url,price')
            ->latest()
            ->paginate(10);

        return response()->json(['success' => true, 'data' => $reservations]);
    }
}


/**
 * Contrôleur REST — Visites (Module 5).
 */
class VisitController extends Controller
{
    public function __construct(
        private readonly VisitService $visitService,
    ) {}

    // =========================================================================
    // POST /api/v1/properties/{property}/visits
    // =========================================================================

    /**
     * Demande une visite pour un bien.
     *
     * @response 201 { data: PropertyVisit }
     */
    public function store(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'scheduled_at'     => 'required|date|after:+2 hours',
            'duration_minutes' => 'sometimes|integer|in:30,60,90,120',
            'meeting_point'    => 'sometimes|string|max:255',
            'reservation_id'   => 'sometimes|uuid|exists:reservations,id',
            'notes'            => 'sometimes|string|max:1000',
        ]);

        $visit = $this->visitService->requestVisit(
            $property,
            $request->user(),
            Carbon::parse($request->input('scheduled_at')),
            $request->integer('duration_minutes', 60),
            $request->only(['meeting_point', 'reservation_id', 'notes'])
        );

        return response()->json([
            'success' => true,
            'message' => 'Demande de visite envoyée. Le propriétaire va confirmer.',
            'data'    => $visit->load('property:id,title,address,city'),
        ], 201);
    }

    // =========================================================================
    // POST /api/v1/visits/{visit}/confirm
    // =========================================================================

    /**
     * Confirme une visite (propriétaire uniquement).
     *
     * @response 200 { message }
     */
    public function confirm(Request $request, PropertyVisit $visit): JsonResponse
    {
        $request->validate([
            'access_instructions' => 'sometimes|string|max:500',
        ]);

        $this->visitService->confirm(
            $visit,
            $request->user(),
            $request->input('access_instructions')
        );

        return response()->json([
            'success' => true,
            'message' => 'Visite confirmée. Le visiteur a été notifié.',
        ]);
    }

    // =========================================================================
    // PUT /api/v1/visits/{visit}/reschedule
    // =========================================================================

    /**
     * Reporte une visite à un nouveau créneau.
     *
     * @response 200 { message, data: { new_scheduled_at } }
     */
    public function reschedule(Request $request, PropertyVisit $visit): JsonResponse
    {
        $request->validate([
            'scheduled_at' => 'required|date|after:+2 hours',
        ]);

        $this->visitService->reschedule(
            $visit,
            $request->user(),
            Carbon::parse($request->input('scheduled_at'))
        );

        return response()->json([
            'success' => true,
            'message' => 'Visite reportée.',
            'data'    => ['new_scheduled_at' => $visit->fresh()->scheduled_at->toIso8601String()],
        ]);
    }

    // =========================================================================
    // DELETE /api/v1/visits/{visit}
    // =========================================================================

    /**
     * Annule une visite.
     *
     * @response 200 { message }
     */
    public function cancel(Request $request, PropertyVisit $visit): JsonResponse
    {
        $request->validate(['reason' => 'sometimes|string|max:500']);

        $this->visitService->cancel($visit, $request->user(), $request->input('reason', ''));

        return response()->json([
            'success' => true,
            'message' => 'Visite annulée.',
        ]);
    }

    // =========================================================================
    // POST /api/v1/visits/{visit}/feedback
    // =========================================================================

    /**
     * Soumet un feedback post-visite (visiteur uniquement).
     *
     * @response 200 { message }
     */
    public function feedback(Request $request, PropertyVisit $visit): JsonResponse
    {
        $request->validate([
            'rating'   => 'required|integer|min:1|max:5',
            'feedback' => 'sometimes|string|max:2000',
        ]);

        if ($visit->visitor_id !== $request->user()->id) {
            abort(403, 'Seul le visiteur peut soumettre un feedback.');
        }

        $visit->submitFeedback(
            $request->integer('rating'),
            $request->input('feedback', '')
        );

        return response()->json([
            'success' => true,
            'message' => 'Merci pour votre retour !',
        ]);
    }

    // =========================================================================
    // GET /api/v1/properties/{property}/visits/available-slots
    // =========================================================================

    /**
     * Retourne les créneaux disponibles pour les 7 prochains jours.
     *
     * @response 200 { data: { slots: string[], next_available: string } }
     */
    public function availableSlots(Request $request, Property $property): JsonResponse
    {
        $from  = Carbon::parse($request->input('from', now()));
        $days  = $request->integer('days', 7);

        $slots = $this->visitService->getAvailableSlots($property, $from, min($days, 14));

        return response()->json([
            'success' => true,
            'data'    => [
                'slots'          => $slots->map(fn($s) => $s->toIso8601String())->values(),
                'next_available' => $slots->first()?->toIso8601String(),
                'count'          => $slots->count(),
            ],
        ]);
    }

    // =========================================================================
    // PUT /api/v1/owner/availabilities
    // =========================================================================

    /**
     * Configure les disponibilités du propriétaire pour les visites.
     *
     * @response 200 { message }
     */
    public function setAvailabilities(Request $request): JsonResponse
    {
        $request->validate([
            'availabilities'                => 'required|array',
            'availabilities.*.day_of_week'  => 'required_without:availabilities.*.specific_date|nullable|integer|between:0,6',
            'availabilities.*.start_time'   => 'required|date_format:H:i',
            'availabilities.*.end_time'     => 'required|date_format:H:i|after:availabilities.*.start_time',
            'availabilities.*.is_recurring' => 'sometimes|boolean',
            'availabilities.*.specific_date'=> 'required_without:availabilities.*.day_of_week|nullable|date',
            'availabilities.*.is_blocked'   => 'sometimes|boolean',
            'availabilities.*.property_id'  => 'sometimes|uuid|exists:properties,id',
        ]);

        $owner = $request->user();

        // Remplacer toutes les disponibilités récurrentes
        \App\Models\OwnerAvailability::where('owner_id', $owner->id)
            ->where('is_recurring', true)
            ->delete();

        foreach ($request->input('availabilities') as $avail) {
            \App\Models\OwnerAvailability::create(array_merge($avail, [
                'owner_id' => $owner->id,
            ]));
        }

        return response()->json([
            'success' => true,
            'message' => 'Disponibilités mises à jour.',
        ]);
    }
}
