<?php

namespace App\Services\Reservation;

use App\Events\Reservation\ReservationCancelled;
use App\Events\Reservation\ReservationCreated;
use App\Events\Reservation\ReservationExpired;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\Reservation\ReservationCancelledNotification;
use App\Notifications\Reservation\ReservationConfirmedNotification;
use App\Notifications\Reservation\ReservationExpiredNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service de gestion des réservations (blocage 72h).
 * Gère création, annulation, expiration automatique et finalisation.
 */
class ReservationService
{
    // =========================================================================
    // CRÉATION
    // =========================================================================

    /**
     * Crée une réservation et bloque le bien pour 72h.
     * Un seul bien ne peut être réservé qu'une fois simultanément.
     *
     * @throws ValidationException
     */
    public function create(Property $property, User $buyer, array $data = []): Reservation
    {
        $this->assertCanReserve($property, $buyer);

        return DB::transaction(function () use ($property, $buyer, $data) {
            // Créer la réservation
            $reservation = Reservation::create([
                'property_id'      => $property->id,
                'buyer_id'         => $buyer->id,
                'property_price'   => $property->price,
                'currency'         => $property->currency,
                'deposit_amount'   => $data['deposit_amount'] ?? 0,
                'buyer_conditions' => $data['buyer_conditions'] ?? null,
            ]);

            // Bloquer le bien
            $property->transitionTo(
                Property::STATUS_RESERVED,
                $buyer,
                "Réservé par {$buyer->full_name} jusqu'au " . $reservation->expires_at->format('d/m/Y H:i')
            );

            // Notifier le propriétaire
            $property->owner->notify(new ReservationConfirmedNotification($reservation));

            event(new ReservationCreated($reservation));

            return $reservation;
        });
    }

    // =========================================================================
    // ANNULATION
    // =========================================================================

    /**
     * Annule une réservation active (acheteur, propriétaire ou admin).
     * Libère le bien automatiquement.
     *
     * @throws ValidationException
     */
    public function cancel(Reservation $reservation, User $cancelledBy, string $reason = ''): void
    {
        if ($reservation->status !== Reservation::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'reservation' => "Seule une réservation active peut être annulée.",
            ]);
        }

        $this->assertCanCancel($reservation, $cancelledBy);

        DB::transaction(function () use ($reservation, $cancelledBy, $reason) {
            $reservation->cancel($cancelledBy, $reason);

            // Remettre le bien en publication
            $reservation->property->update([
                'status'         => Property::STATUS_PUBLISHED,
                'reserved_until' => null,
            ]);

            // Enregistrer la transition
            $reservation->property->statusHistories()->create([
                'changed_by'  => $cancelledBy->id,
                'from_status' => Property::STATUS_RESERVED,
                'to_status'   => Property::STATUS_PUBLISHED,
                'comment'     => "Réservation annulée : {$reason}",
            ]);

            // Notifier les deux parties
            $reservation->buyer->notify(new ReservationCancelledNotification($reservation, $reason));
            $reservation->property->owner->notify(new ReservationCancelledNotification($reservation, $reason));

            event(new ReservationCancelled($reservation));
        });
    }

    // =========================================================================
    // EXPIRATION AUTOMATIQUE (JOB SCHEDULER)
    // =========================================================================

    /**
     * Libère toutes les réservations expirées.
     * Appelé toutes les 15 minutes par le Scheduler.
     *
     * @return int Nombre de réservations libérées
     */
    public function releaseExpired(): int
    {
        $expired = Reservation::expired()->with('property')->get();
        $count   = 0;

        foreach ($expired as $reservation) {
            DB::transaction(function () use ($reservation) {
                $reservation->expire();

                // Libérer le bien
                $reservation->property->update([
                    'status'         => Property::STATUS_PUBLISHED,
                    'reserved_until' => null,
                ]);

                // Enregistrer la transition dans l'historique
                $systemUser = User::where('email', config('app.system_user_email'))->first();
                if ($systemUser) {
                    $reservation->property->statusHistories()->create([
                        'changed_by'  => $systemUser->id,
                        'from_status' => Property::STATUS_RESERVED,
                        'to_status'   => Property::STATUS_PUBLISHED,
                        'comment'     => 'Réservation expirée — bien remis en vente automatiquement.',
                    ]);
                }

                // Notifier l'acheteur
                $reservation->buyer->notify(new ReservationExpiredNotification($reservation));

                event(new ReservationExpired($reservation));
            });

            $count++;
        }

        return $count;
    }

    // =========================================================================
    // FINALISATION (déclenché après paiement — Module 6)
    // =========================================================================

    /**
     * Finalise la réservation après paiement complet.
     * Transition du bien vers sold ou rented.
     *
     * @throws ValidationException
     */
    public function complete(Reservation $reservation, User $completedBy): void
    {
        if ($reservation->status !== Reservation::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'reservation' => "Seule une réservation active peut être finalisée.",
            ]);
        }

        DB::transaction(function () use ($reservation, $completedBy) {
            $reservation->complete();

            // Transition du bien selon le type de transaction
            $newStatus = $reservation->property->listing_type === 'sale'
                ? Property::STATUS_SOLD
                : Property::STATUS_RENTED;

            $reservation->property->transitionTo($newStatus, $completedBy, 'Paiement finalisé.');
        });
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Vérifie qu'un bien peut être réservé.
     *
     * @throws ValidationException
     */
    private function assertCanReserve(Property $property, User $buyer): void
    {
        if ($property->status !== Property::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'property' => "Ce bien n'est pas disponible à la réservation (statut : {$property->status}).",
            ]);
        }

        // Un acheteur ne peut pas réserver son propre bien
        if ($property->owner_id === $buyer->id) {
            throw ValidationException::withMessages([
                'property' => "Vous ne pouvez pas réserver votre propre bien.",
            ]);
        }

        // Vérifier qu'aucune réservation active n'existe déjà (double protection)
        if (Reservation::active()->where('property_id', $property->id)->exists()) {
            throw ValidationException::withMessages([
                'property' => "Ce bien est déjà réservé.",
            ]);
        }

        // Vérifier que l'acheteur n'a pas trop de réservations actives simultanées (max 3)
        $activeBuyerReservations = Reservation::active()->where('buyer_id', $buyer->id)->count();
        if ($activeBuyerReservations >= 3) {
            throw ValidationException::withMessages([
                'buyer' => "Vous avez atteint le maximum de 3 réservations simultanées.",
            ]);
        }
    }

    /**
     * Vérifie que l'utilisateur a le droit d'annuler.
     *
     * @throws ValidationException
     */
    private function assertCanCancel(Reservation $reservation, User $user): void
    {
        $isBuyer = $reservation->buyer_id === $user->id;
        $isOwner = $reservation->property->owner_id === $user->id;
        $isAdmin = $user->hasRole('admin');

        if (! $isBuyer && ! $isOwner && ! $isAdmin) {
            throw ValidationException::withMessages([
                'permission' => "Vous n'êtes pas autorisé à annuler cette réservation.",
            ]);
        }
    }
}
