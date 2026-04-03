<?php

namespace App\Console\Commands;

use App\Services\Reservation\ReservationService;
use App\Services\Reservation\VisitService;
use Illuminate\Console\Command;

/**
 * Commande : Libère les réservations expirées.
 * À planifier toutes les 15 minutes.
 *
 *   $schedule->command('reservations:release-expired')->everyFifteenMinutes();
 */
class ReleaseExpiredReservations extends Command
{
    protected $signature   = 'reservations:release-expired {--dry-run}';
    protected $description = 'Libère les biens dont la réservation de 72h a expiré.';

    public function handle(ReservationService $service): int
    {
        if ($this->option('dry-run')) {
            $count = \App\Models\Reservation::expired()->count();
            $this->warn("Mode simulation — {$count} réservation(s) expirée(s) détectée(s).");
            return self::SUCCESS;
        }

        $released = $service->releaseExpired();

        if ($released > 0) {
            $this->info("✅ {$released} réservation(s) expirée(s) libérée(s).");
        } else {
            $this->line('Aucune réservation expirée.');
        }

        return self::SUCCESS;
    }
}


/**
 * Commande : Envoie les rappels de visites (24h et 1h avant).
 * À planifier toutes les 30 minutes.
 *
 *   $schedule->command('visits:send-reminders')->everyThirtyMinutes();
 */
class SendVisitReminders extends Command
{
    protected $signature   = 'visits:send-reminders';
    protected $description = 'Envoie les rappels 24h et 1h avant les visites confirmées.';

    public function handle(VisitService $service): int
    {
        $stats = $service->sendReminders();

        $this->table(
            ['Type de rappel', 'Envoyés'],
            [
                ['Rappels 24h', $stats['sent_24h']],
                ['Rappels 1h',  $stats['sent_1h']],
            ]
        );

        return self::SUCCESS;
    }
}
