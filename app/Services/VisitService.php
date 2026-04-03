<?php

namespace App\Services\Reservation;

use App\Models\OwnerAvailability;
use App\Models\Property;
use App\Models\PropertyVisit;
use App\Models\User;
use App\Notifications\Visit\VisitCancelledNotification;
use App\Notifications\Visit\VisitConfirmedNotification;
use App\Notifications\Visit\VisitReminderNotification;
use App\Notifications\Visit\VisitRequestedNotification;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service de gestion des visites immobilières.
 * Planification, détection de conflits, rappels et synchronisation Google Calendar.
 */
class VisitService
{
    public function __construct(
        private readonly CalendarService $calendarService,
    ) {}

    // =========================================================================
    // DEMANDE DE VISITE
    // =========================================================================

    /**
     * Demande une visite pour un bien immobilier.
     * Vérifie les disponibilités et les conflits avant de créer.
     *
     * @throws ValidationException
     */
    public function requestVisit(
        Property $property,
        User     $visitor,
        Carbon   $scheduledAt,
        int      $durationMinutes = 60,
        array    $options = []
    ): PropertyVisit {
        $this->assertCanVisit($property, $visitor, $scheduledAt);

        // Détecter les conflits avec les visites existantes
        $conflict = $this->detectConflict($property, $scheduledAt, $durationMinutes);
        if ($conflict) {
            throw ValidationException::withMessages([
                'scheduled_at' => "Ce créneau est déjà occupé. " .
                    "Prochains créneaux disponibles : " .
                    $this->getNextAvailableSlots($property, $scheduledAt, 3)
                         ->map(fn($s) => $s->format('d/m H:i'))
                         ->implode(', '),
            ]);
        }

        return DB::transaction(function () use ($property, $visitor, $scheduledAt, $durationMinutes, $options) {
            $visit = PropertyVisit::create([
                'property_id'      => $property->id,
                'visitor_id'       => $visitor->id,
                'reservation_id'   => $options['reservation_id'] ?? null,
                'status'           => PropertyVisit::STATUS_PENDING,
                'scheduled_at'     => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'meeting_point'    => $options['meeting_point'] ?? null,
                'notes'            => $options['notes'] ?? null,
            ]);

            // Notifier le propriétaire de la demande
            $property->owner->notify(new VisitRequestedNotification($visit));

            return $visit;
        });
    }

    // =========================================================================
    // CONFIRMATION PAR LE PROPRIÉTAIRE
    // =========================================================================

    /**
     * Confirme une visite et synchronise les calendriers.
     *
     * @throws ValidationException
     */
    public function confirm(
        PropertyVisit $visit,
        User          $owner,
        ?string       $accessInstructions = null
    ): void {
        if ($visit->property->owner_id !== $owner->id && ! $owner->hasRole('admin')) {
            throw ValidationException::withMessages([
                'permission' => "Seul le propriétaire peut confirmer cette visite.",
            ]);
        }

        DB::transaction(function () use ($visit, $owner, $accessInstructions) {
            $visit->confirm($owner, $accessInstructions);

            // Synchroniser avec Google Calendar pour les deux parties
            $this->calendarService->createEvent($visit);

            // Notifier le visiteur
            $visit->visitor->notify(new VisitConfirmedNotification($visit));
        });
    }

    // =========================================================================
    // REPORT DE VISITE
    // =========================================================================

    /**
     * Reporte une visite à un nouveau créneau (propriétaire propose, visiteur confirme).
     *
     * @throws ValidationException
     */
    public function reschedule(
        PropertyVisit $visit,
        User          $requestedBy,
        Carbon        $newTime
    ): void {
        if ($newTime->isPast() || $newTime->lt(now()->addHours(2))) {
            throw ValidationException::withMessages([
                'scheduled_at' => "Le nouveau créneau doit être dans au moins 2 heures.",
            ]);
        }

        $conflict = $this->detectConflict($visit->property, $newTime, $visit->duration_minutes, $visit->id);
        if ($conflict) {
            throw ValidationException::withMessages([
                'scheduled_at' => "Ce créneau est déjà occupé.",
            ]);
        }

        DB::transaction(function () use ($visit, $newTime) {
            $oldTime = $visit->scheduled_at;
            $visit->reschedule($newTime);

            // Mettre à jour l'événement Google Calendar
            if ($visit->calendar_synced) {
                $this->calendarService->updateEvent($visit);
            }

            // Notifier le visiteur du report
            $visit->visitor->notify(
                new VisitConfirmedNotification($visit, isReschedule: true, previousTime: $oldTime)
            );
        });
    }

    // =========================================================================
    // ANNULATION
    // =========================================================================

    /**
     * Annule une visite (visiteur, propriétaire ou admin).
     */
    public function cancel(PropertyVisit $visit, User $cancelledBy, string $reason = ''): void
    {
        DB::transaction(function () use ($visit, $cancelledBy, $reason) {
            $visit->update(['status' => PropertyVisit::STATUS_CANCELLED]);

            // Supprimer l'événement Google Calendar
            if ($visit->calendar_synced) {
                $this->calendarService->deleteEvent($visit);
            }

            // Notifier les deux parties
            $visit->visitor->notify(new VisitCancelledNotification($visit, $reason));
            $visit->property->owner->notify(new VisitCancelledNotification($visit, $reason));
        });
    }

    // =========================================================================
    // RAPPELS AUTOMATIQUES (JOB SCHEDULER)
    // =========================================================================

    /**
     * Envoie les rappels 24h et 1h avant les visites confirmées.
     * Appelé toutes les 30 minutes par le Scheduler.
     */
    public function sendReminders(): array
    {
        $stats = ['sent_24h' => 0, 'sent_1h' => 0];

        // Rappels 24h
        PropertyVisit::needsReminder24h()->each(function (PropertyVisit $visit) use (&$stats) {
            $visit->visitor->notify(new VisitReminderNotification($visit, '24h'));
            $visit->property->owner->notify(new VisitReminderNotification($visit, '24h'));
            $visit->update(['reminder_24h_sent' => true]);
            $stats['sent_24h']++;
        });

        // Rappels 1h
        PropertyVisit::needsReminder1h()->each(function (PropertyVisit $visit) use (&$stats) {
            $visit->visitor->notify(new VisitReminderNotification($visit, '1h'));
            $visit->update(['reminder_1h_sent' => true]);
            $stats['sent_1h']++;
        });

        return $stats;
    }

    // =========================================================================
    // DISPONIBILITÉS & CRÉNEAUX
    // =========================================================================

    /**
     * Retourne les créneaux disponibles d'un bien sur une semaine.
     * Tient compte des disponibilités du propriétaire et des visites existantes.
     */
    public function getAvailableSlots(Property $property, Carbon $from, int $days = 7): Collection
    {
        $slots      = collect();
        $owner      = $property->owner;
        $visitedSlots = PropertyVisit::where('property_id', $property->id)
            ->upcoming()
            ->pluck('scheduled_at');

        for ($d = 0; $d < $days; $d++) {
            $date     = $from->copy()->addDays($d)->startOfDay();
            $dayOfWeek= $date->dayOfWeek;

            // Récupérer les disponibilités récurrentes pour ce jour
            $availabilities = OwnerAvailability::where('owner_id', $owner->id)
                ->where(fn($q) =>
                    $q->where(fn($r) =>
                        $r->where('is_recurring', true)->where('day_of_week', $dayOfWeek)
                    )->orWhere(fn($r) =>
                        $r->where('is_recurring', false)->whereDate('specific_date', $date)
                    )
                )
                ->where('is_active', true)
                ->get();

            foreach ($availabilities as $avail) {
                if ($avail->is_blocked) continue;

                // Générer des créneaux d'1h dans la plage disponible
                $slotStart = $date->copy()->setTimeFromTimeString($avail->start_time);
                $slotEnd   = $date->copy()->setTimeFromTimeString($avail->end_time);

                while ($slotStart->lt($slotEnd->copy()->subHour()) && $slotStart->gt(now()->addHours(2))) {
                    // Vérifier qu'aucune visite ne chevauche ce créneau
                    $isBooked = $visitedSlots->contains(
                        fn($v) => abs($slotStart->diffInMinutes($v)) < 90
                    );

                    if (! $isBooked) {
                        $slots->push($slotStart->copy());
                    }

                    $slotStart->addHour();
                }
            }
        }

        return $slots->sortValues();
    }

    /**
     * Retourne les N prochains créneaux disponibles à partir d'une date.
     */
    public function getNextAvailableSlots(Property $property, Carbon $from, int $count = 3): Collection
    {
        return $this->getAvailableSlots($property, $from, 14)->take($count);
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Vérifie qu'une visite peut être planifiée.
     *
     * @throws ValidationException
     */
    private function assertCanVisit(Property $property, User $visitor, Carbon $scheduledAt): void
    {
        if (! in_array($property->status, [Property::STATUS_PUBLISHED, Property::STATUS_RESERVED])) {
            throw ValidationException::withMessages([
                'property' => "Ce bien n'accepte pas de visites pour le moment.",
            ]);
        }

        if ($scheduledAt->isPast() || $scheduledAt->lt(now()->addHours(2))) {
            throw ValidationException::withMessages([
                'scheduled_at' => "La visite doit être planifiée au moins 2 heures à l'avance.",
            ]);
        }

        if ($property->owner_id === $visitor->id) {
            throw ValidationException::withMessages([
                'property' => "Vous ne pouvez pas planifier une visite de votre propre bien.",
            ]);
        }

        // Max 2 visites planifiées simultanément sur le même bien par visiteur
        $existing = PropertyVisit::where('property_id', $property->id)
            ->where('visitor_id', $visitor->id)
            ->upcoming()
            ->count();

        if ($existing >= 2) {
            throw ValidationException::withMessages([
                'visitor' => "Vous avez déjà 2 visites planifiées pour ce bien.",
            ]);
        }
    }

    /**
     * Détecte un conflit d'horaire avec les visites existantes.
     * Retourne la visite en conflit ou null.
     */
    private function detectConflict(
        Property $property,
        Carbon   $start,
        int      $durationMinutes,
        ?string  $excludeVisitId = null
    ): ?PropertyVisit {
        $end   = $start->copy()->addMinutes($durationMinutes);
        $buffer = 30; // minutes de tampon entre visites

        return PropertyVisit::where('property_id', $property->id)
            ->whereIn('status', [PropertyVisit::STATUS_PENDING, PropertyVisit::STATUS_CONFIRMED])
            ->when($excludeVisitId, fn($q) => $q->where('id', '!=', $excludeVisitId))
            ->where(function ($q) use ($start, $end, $buffer) {
                // Chevauchement : la visite existante overlap avec le créneau + tampon
                $q->where('scheduled_at', '<', $end->copy()->addMinutes($buffer))
                  ->whereRaw(
                      "scheduled_at + (duration_minutes + ?) * interval '1 minute' > ?",
                      [$buffer, $start->toDateTimeString()]
                  );
            })
            ->first();
    }
}
