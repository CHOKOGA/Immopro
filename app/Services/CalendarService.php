<?php

namespace App\Services\Reservation;

use App\Models\PropertyVisit;
use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventAttendee;
use Google\Service\Calendar\EventDateTime;
use Illuminate\Support\Facades\Log;

/**
 * Service de synchronisation Google Calendar.
 * Crée, met à jour et supprime des événements pour les visites confirmées.
 * Utilise OAuth2 par utilisateur (token stocké en base).
 */
class CalendarService
{
    private GoogleClient $client;

    public function __construct()
    {
        $this->client = new GoogleClient();
        $this->client->setClientId(config('services.google.client_id'));
        $this->client->setClientSecret(config('services.google.client_secret'));
        $this->client->addScope(Calendar::CALENDAR_EVENTS);
    }

    /**
     * Crée un événement Google Calendar pour une visite confirmée.
     * Crée des événements séparés pour le visiteur et le propriétaire.
     */
    public function createEvent(PropertyVisit $visit): void
    {
        $property = $visit->property;
        $visitor  = $visit->visitor;
        $owner    = $property->owner;

        $eventTitle = "Visite — {$property->title}";
        $eventBody  = $this->buildEventDescription($visit);

        $eventStart = new EventDateTime();
        $eventStart->setDateTime($visit->scheduled_at->toRfc3339String());
        $eventStart->setTimeZone('Africa/Douala');

        $eventEnd = new EventDateTime();
        $eventEnd->setDateTime($visit->ends_at->toRfc3339String());
        $eventEnd->setTimeZone('Africa/Douala');

        // ── Événement pour le visiteur ─────────────────────────────────────
        try {
            if ($visitor->google_access_token) {
                $this->client->setAccessToken($visitor->google_access_token);
                $service = new Calendar($this->client);

                $event = new Event([
                    'summary'     => $eventTitle,
                    'description' => $eventBody,
                    'location'    => $visit->meeting_point ?? $property->address . ', ' . $property->city,
                    'start'       => $eventStart,
                    'end'         => $eventEnd,
                    'reminders'   => [
                        'useDefault' => false,
                        'overrides'  => [
                            ['method' => 'email',  'minutes' => 24 * 60],
                            ['method' => 'popup',  'minutes' => 60],
                        ],
                    ],
                    'colorId' => '7', // bleu Google
                ]);

                $created = $service->events->insert('primary', $event);
                $visit->update([
                    'google_event_id_visitor' => $created->getId(),
                    'calendar_synced'         => true,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("Google Calendar (visiteur) échoué pour visite {$visit->id}: " . $e->getMessage());
        }

        // ── Événement pour le propriétaire ────────────────────────────────
        try {
            if ($owner->google_access_token) {
                $this->client->setAccessToken($owner->google_access_token);
                $service = new Calendar($this->client);

                $event = new Event([
                    'summary'     => "Visite acheteur — {$property->title}",
                    'description' => "Visiteur : {$visitor->full_name}\n" . $eventBody,
                    'location'    => $property->address . ', ' . $property->city,
                    'start'       => $eventStart,
                    'end'         => $eventEnd,
                    'reminders'   => [
                        'useDefault' => false,
                        'overrides'  => [
                            ['method' => 'popup', 'minutes' => 60],
                            ['method' => 'popup', 'minutes' => 15],
                        ],
                    ],
                ]);

                $created = $service->events->insert('primary', $event);
                $visit->update(['google_event_id_owner' => $created->getId()]);
            }
        } catch (\Throwable $e) {
            Log::warning("Google Calendar (propriétaire) échoué pour visite {$visit->id}: " . $e->getMessage());
        }
    }

    /**
     * Met à jour un événement existant (en cas de report).
     */
    public function updateEvent(PropertyVisit $visit): void
    {
        $newStart = new EventDateTime();
        $newStart->setDateTime($visit->scheduled_at->toRfc3339String());
        $newStart->setTimeZone('Africa/Douala');

        $newEnd = new EventDateTime();
        $newEnd->setDateTime($visit->ends_at->toRfc3339String());
        $newEnd->setTimeZone('Africa/Douala');

        foreach ([
            [$visit->visitor, $visit->google_event_id_visitor],
            [$visit->property->owner, $visit->google_event_id_owner],
        ] as [$user, $eventId]) {
            if (! $user->google_access_token || ! $eventId) continue;

            try {
                $this->client->setAccessToken($user->google_access_token);
                $service = new Calendar($this->client);

                $event = $service->events->get('primary', $eventId);
                $event->setStart($newStart);
                $event->setEnd($newEnd);
                $event->setSummary("[REPORTÉ] " . $event->getSummary());
                $service->events->update('primary', $eventId, $event);
            } catch (\Throwable $e) {
                Log::warning("Mise à jour Calendar échouée pour event {$eventId}: " . $e->getMessage());
            }
        }
    }

    /**
     * Supprime les événements Calendar lors d'une annulation.
     */
    public function deleteEvent(PropertyVisit $visit): void
    {
        foreach ([
            [$visit->visitor, $visit->google_event_id_visitor],
            [$visit->property->owner, $visit->google_event_id_owner],
        ] as [$user, $eventId]) {
            if (! $user->google_access_token || ! $eventId) continue;

            try {
                $this->client->setAccessToken($user->google_access_token);
                $service = new Calendar($this->client);
                $service->events->delete('primary', $eventId);
            } catch (\Throwable $e) {
                Log::warning("Suppression Calendar échouée pour event {$eventId}: " . $e->getMessage());
            }
        }

        $visit->update([
            'google_event_id_visitor' => null,
            'google_event_id_owner'   => null,
            'calendar_synced'         => false,
        ]);
    }

    /**
     * Construit la description de l'événement Calendar.
     */
    private function buildEventDescription(PropertyVisit $visit): string
    {
        $property = $visit->property;
        $lines    = [
            "📍 {$property->address}, {$property->city}",
            "💰 {$property->formatted_price}",
            "🏠 {$property->title}",
        ];

        if ($visit->meeting_point) {
            $lines[] = "📌 Point de rendez-vous : {$visit->meeting_point}";
        }

        if ($visit->access_instructions) {
            $lines[] = "🔑 Accès : {$visit->access_instructions}";
        }

        $lines[] = "";
        $lines[] = "Référence visite : {$visit->id}";
        $lines[] = "Plateforme : " . config('app.url');

        return implode("\n", $lines);
    }
}
