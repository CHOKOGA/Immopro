<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Property;
use App\Models\Payment;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReservationController extends Controller
{
    /**
     * Create a new reservation
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'property_id' => 'required|exists:properties,id',
            'message' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = Auth::user();
            $property = Property::findOrFail($request->property_id);

            // Check if property can be reserved
            if (!$property->canBeReserved()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This property cannot be reserved',
                    'reason' => $this->getReservationBlockReason($property),
                ], 422);
            }

            // Check if user already has an active reservation
            $existingReservation = Reservation::where('user_id', $user->id)
                ->where('property_id', $property->id)
                ->where('status', 'active')
                ->first();

            if ($existingReservation) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active reservation for this property',
                ], 422);
            }

            // Calculate reservation fee
            $reservationFee = $property->calculateReservationFee();
            $expiresAt = now()->addHours(config('immopro.reservation_duration_hours', 72));

            // Create reservation
            $reservation = Reservation::create([
                'user_id' => $user->id,
                'property_id' => $property->id,
                'status' => 'active',
                'reservation_fee' => $reservationFee,
                'currency' => $property->currency,
                'expires_at' => $expiresAt,
                'message' => $request->message,
            ]);

            // Mark property as unavailable
            $property->update(['is_available' => false]);

            // Create notifications
            $this->sendReservationNotifications($reservation);

            return response()->json([
                'success' => true,
                'message' => 'Reservation created successfully',
                'data' => [
                    'reservation' => $reservation->load(['user', 'property']),
                    'expires_at' => $expiresAt,
                    'time_remaining' => $expiresAt->diffForHumans(),
                    'reservation_fee' => $reservationFee,
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display a listing of user's reservations
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $query = $user->reservations()
                ->with(['property', 'property.owner', 'visits']);

            // Apply filters
            if ($request->status) {
                $query->where('status', $request->status);
            }

            if ($request->payment_status) {
                $query->where('payment_status', $request->payment_status);
            }

            $reservations = $query->orderBy('created_at', 'desc')
                ->paginate($request->per_page ?? 15);

            return response()->json([
                'success' => true,
                'data' => [
                    'reservations' => $reservations,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch reservations',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified reservation
     */
    public function show(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $reservation = Reservation::with([
                'property',
                'property.owner',
                'user',
                'visits',
                'payments'
            ])
            ->findOrFail($id);

            // Check if user owns the reservation or is the property owner
            if ($reservation->user_id !== $user->id && $reservation->property->owner_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access',
                ], 403);
            }

            // Calculate time remaining for active reservations
            $timeRemaining = null;
            if ($reservation->status === 'active' && $reservation->expires_at) {
                $timeRemaining = $reservation->expires_at->diffForHumans();
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'reservation' => $reservation,
                    'time_remaining' => $timeRemaining,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel a reservation
     */
    public function cancel(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $reservation = Reservation::findOrFail($id);

            // Check if user owns the reservation
            if ($reservation->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to cancel this reservation',
                ], 403);
            }

            // Check if reservation can be cancelled
            if (!in_array($reservation->status, ['active', 'accepted'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'This reservation cannot be cancelled',
                ], 422);
            }

            // Update reservation status
            $reservation->update([
                'status' => 'cancelled',
                'auto_cancelled_at' => now(),
            ]);

            // Make property available again
            $reservation->property->update(['is_available' => true]);

            // Send notifications
            $this->sendCancellationNotifications($reservation);

            return response()->json([
                'success' => true,
                'message' => 'Reservation cancelled successfully',
                'data' => [
                    'reservation' => $reservation->fresh(),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Accept a reservation (property owner)
     */
    public function accept(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $reservation = Reservation::findOrFail($id);

            // Check if user is the property owner
            if ($reservation->property->owner_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to accept this reservation',
                ], 403);
            }

            // Check if reservation is active
            if ($reservation->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'This reservation is no longer active',
                ], 422);
            }

            // Accept reservation
            $reservation->update(['status' => 'accepted']);

            // Send notifications
            $this->sendAcceptanceNotifications($reservation);

            return response()->json([
                'success' => true,
                'message' => 'Reservation accepted successfully',
                'data' => [
                    'reservation' => $reservation->fresh(),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to accept reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reject a reservation (property owner)
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = Auth::user();
            $reservation = Reservation::findOrFail($id);

            // Check if user is the property owner
            if ($reservation->property->owner_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to reject this reservation',
                ], 403);
            }

            // Check if reservation is active
            if ($reservation->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'This reservation is no longer active',
                ], 422);
            }

            // Reject reservation
            $reservation->update([
                'status' => 'rejected',
                'rejection_reason' => $request->reason,
            ]);

            // Make property available again
            $reservation->property->update(['is_available' => true]);

            // Send notifications
            $this->sendRejectionNotifications($reservation);

            return response()->json([
                'success' => true,
                'message' => 'Reservation rejected successfully',
                'data' => [
                    'reservation' => $reservation->fresh(),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject reservation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Schedule a visit
     */
    public function scheduleVisit(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'visit_date' => 'required|date|after:today',
            'visit_time' => 'required|string',
            'message' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = Auth::user();
            $reservation = Reservation::findOrFail($id);

            // Check if user owns the reservation
            if ($reservation->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to schedule a visit for this reservation',
                ], 403);
            }

            // Check if reservation is active or accepted
            if (!in_array($reservation->status, ['active', 'accepted'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Visits can only be scheduled for active or accepted reservations',
                ], 422);
            }

            // Create visit
            $visit = $reservation->visits()->create([
                'user_id' => $user->id,
                'owner_id' => $reservation->property->owner_id,
                'visit_date' => $request->visit_date,
                'visit_time' => $request->visit_time,
                'status' => 'scheduled',
                'message' => $request->message,
            ]);

            // Send notifications
            $this->sendVisitScheduledNotifications($visit);

            return response()->json([
                'success' => true,
                'message' => 'Visit scheduled successfully',
                'data' => [
                    'visit' => $visit->load(['user', 'owner', 'reservation']),
                ],
            ], 201);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reservation not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to schedule visit',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get reservation statistics
     */
    public function stats(): JsonResponse
    {
        try {
            $user = Auth::user();

            if ($user->role === 'owner') {
                $stats = $this->getOwnerReservationStats($user);
            } elseif ($user->role === 'client') {
                $stats = $this->getClientReservationStats($user);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ==================== PRIVATE METHODS ====================

    private function getReservationBlockReason(Property $property): string
    {
        if (!$property->is_active) {
            return 'Property is not active';
        }

        if (!$property->is_available) {
            return 'Property is not available';
        }

        if ($property->status !== 'published') {
            return 'Property is not published';
        }

        if ($property->hasActiveReservation()) {
            return 'Property already has an active reservation';
        }

        return 'Unknown reason';
    }

    private function sendReservationNotifications(Reservation $reservation): void
    {
        // Notify property owner
        $reservation->property->owner->notifications()->create([
            'type' => 'reservation_created',
            'title' => 'Nouvelle réservation',
            'content' => "Une nouvelle réservation a été créée pour votre propriété : {$reservation->property->title}",
            'data' => [
                'reservation_id' => $reservation->id,
                'property_id' => $reservation->property_id,
                'user_id' => $reservation->user_id,
            ],
        ]);

        // Notify client
        $reservation->user->notifications()->create([
            'type' => 'reservation_created',
            'title' => 'Réservation créée',
            'content' => "Votre réservation pour {$reservation->property->title} a été créée avec succès",
            'data' => [
                'reservation_id' => $reservation->id,
                'property_id' => $reservation->property_id,
                'expires_at' => $reservation->expires_at,
            ],
        ]);
    }

    private function sendCancellationNotifications(Reservation $reservation): void
    {
        // Notify property owner
        $reservation->property->owner->notifications()->create([
            'type' => 'reservation_cancelled',
            'title' => 'Réservation annulée',
            'content' => "La réservation pour votre propriété a été annulée",
            'data' => [
                'reservation_id' => $reservation->id,
                'property_id' => $reservation->property_id,
            ],
        ]);
    }

    private function sendAcceptanceNotifications(Reservation $reservation): void
    {
        // Notify client
        $reservation->user->notifications()->create([
            'type' => 'reservation_accepted',
            'title' => 'Réservation acceptée',
            'content' => "Votre réservation pour {$reservation->property->title} a été acceptée",
            'data' => [
                'reservation_id' => $reservation->id,
                'property_id' => $reservation->property_id,
            ],
        ]);
    }

    private function sendRejectionNotifications(Reservation $reservation): void
    {
        // Notify client
        $reservation->user->notifications()->create([
            'type' => 'reservation_rejected',
            'title' => 'Réservation refusée',
            'content' => "Votre réservation pour {$reservation->property->title} a été refusée",
            'data' => [
                'reservation_id' => $reservation->id,
                'property_id' => $reservation->property_id,
                'reason' => $reservation->rejection_reason,
            ],
        ]);
    }

    private function sendVisitScheduledNotifications(Visit $visit): void
    {
        // Notify property owner
        $visit->owner->notifications()->create([
            'type' => 'visit_scheduled',
            'title' => 'Visite planifiée',
            'content' => "Une visite a été planifiée pour votre propriété",
            'data' => [
                'visit_id' => $visit->id,
                'reservation_id' => $visit->reservation_id,
                'visit_date' => $visit->visit_date,
                'visit_time' => $visit->visit_time,
            ],
        ]);
    }

    private function getOwnerReservationStats(User $user): array
    {
        $reservations = Reservation::whereHas('property', fn($q) => $q->where('owner_id', $user->id));

        return [
            'total_reservations' => $reservations->count(),
            'active_reservations' => $reservations->where('status', 'active')->count(),
            'accepted_reservations' => $reservations->where('status', 'accepted')->count(),
            'rejected_reservations' => $reservations->where('status', 'rejected')->count(),
            'completed_reservations' => $reservations->where('status', 'completed')->count(),
            'cancelled_reservations' => $reservations->where('status', 'cancelled')->count(),
            'total_revenue' => Payment::whereHas('reservation', fn($q) => $q->whereHas('property', fn($q) => $q->where('owner_id', $user->id)))->where('status', 'completed')->sum('amount'),
            'conversion_rate' => $this->calculateConversionRate($reservations),
            'this_month' => $reservations->whereMonth('created_at', date('m'))->count(),
        ];
    }

    private function getClientReservationStats(User $user): array
    {
        $reservations = $user->reservations();

        return [
            'total_reservations' => $reservations->count(),
            'active_reservations' => $reservations->where('status', 'active')->count(),
            'accepted_reservations' => $reservations->where('status', 'accepted')->count(),
            'rejected_reservations' => $reservations->where('status', 'rejected')->count(),
            'completed_reservations' => $reservations->where('status', 'completed')->count(),
            'cancelled_reservations' => $reservations->where('status', 'cancelled')->count(),
            'total_spent' => Payment::where('user_id', $user->id)->where('status', 'completed')->sum('amount'),
            'this_month' => $reservations->whereMonth('created_at', date('m'))->count(),
        ];
    }

    private function calculateConversionRate($reservations): float
    {
        $total = $reservations->count();
        if ($total === 0) return 0;

        $accepted = $reservations->whereIn('status', ['accepted', 'completed'])->count();
        return round(($accepted / $total) * 100, 2);
    }
}
