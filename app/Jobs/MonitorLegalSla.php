<?php

namespace App\Console\Commands;

use App\Services\Legal\LegalWorkflowService;
use Illuminate\Console\Command;

/**
 * Commande : Surveillance des SLA de validation juridique.
 * Doit être appelée toutes les 30 minutes via le scheduler Laravel.
 *
 * php artisan legal:monitor-sla
 */
class MonitorLegalSla extends Command
{
    protected $signature   = 'legal:monitor-sla';
    protected $description = 'Vérifie les SLA de validation juridique et envoie les alertes nécessaires.';

    public function handle(LegalWorkflowService $service): int
    {
        $this->info('[' . now()->format('Y-m-d H:i:s') . '] Surveillance des SLA en cours...');

        $service->monitorSla();

        $this->info('✅ Surveillance terminée.');
        return self::SUCCESS;
    }
}


// ─────────────────────────────────────────────────────────────────────────────
// Configuration du Scheduler (dans app/Console/Kernel.php ou routes/console.php)
// ─────────────────────────────────────────────────────────────────────────────

/*
 * À ajouter dans routes/console.php (Laravel 11) :
 *
 * use Illuminate\Support\Facades\Schedule;
 *
 * // Surveillance des SLA toutes les 30 minutes
 * Schedule::command('legal:monitor-sla')
 *     ->everyThirtyMinutes()
 *     ->withoutOverlapping()
 *     ->runInBackground()
 *     ->onFailure(function () {
 *         \Illuminate\Support\Facades\Log::error('MonitorLegalSla a échoué.');
 *     });
 *
 * // Libération automatique des réservations expirées (72h)
 * Schedule::command('reservations:release-expired')
 *     ->everyFifteenMinutes()
 *     ->withoutOverlapping();
 */


// ─────────────────────────────────────────────────────────────────────────────
// JOB : Libération automatique des réservations expirées
// ─────────────────────────────────────────────────────────────────────────────

namespace App\Jobs;

use App\Models\Property;
use App\Services\Property\PropertyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job : Libère les réservations de biens dont les 72h sont expirées.
 * Dispatché par le scheduler toutes les 15 minutes.
 */
class ReleaseExpiredReservations implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 120;

    public function handle(PropertyService $propertyService): void
    {
        $expired = Property::where('status', 'reserved')
            ->where('reserved_until', '<', now())
            ->get();

        foreach ($expired as $property) {
            try {
                $propertyService->releaseExpiredReservation($property);
                Log::info("Réservation expirée libérée : {$property->id} — {$property->title}");
            } catch (\Throwable $e) {
                Log::error("Erreur libération réservation {$property->id} : " . $e->getMessage());
            }
        }

        Log::info("[ReleaseExpiredReservations] {$expired->count()} réservations traitées.");
    }
}


// ─────────────────────────────────────────────────────────────────────────────
// EVENTS du workflow juridique
// ─────────────────────────────────────────────────────────────────────────────

namespace App\Events\Legal;

use App\Models\LegalOpinion;
use App\Models\LegalReviewQueue;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Événement : Avis juridique émis. */
class LegalOpinionIssued
{
    use Dispatchable, SerializesModels;
    public function __construct(public readonly LegalOpinion $opinion) {}
}

/** Événement : Dossier assigné à un conseiller. */
class ReviewAssigned
{
    use Dispatchable, SerializesModels;
    public function __construct(
        public readonly LegalReviewQueue $review,
        public readonly User             $reviewer
    ) {}
}

/** Événement : SLA dépassé. */
class SlaBreached
{
    use Dispatchable, SerializesModels;
    public function __construct(public readonly LegalReviewQueue $review) {}
}
