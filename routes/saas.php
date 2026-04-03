<?php

// ── routes/saas.php ────────────────────────────────────────────────────────────

use App\Http\Controllers\Api\V1\SaasController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes monétisation SaaS — Module 10
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ── Plans (publics — pas d'auth) ─────────────────────────────────────────
    Route::get('plans', [SaasController::class, 'plans'])->name('plans.index');
    Route::get('boost/prices', [SaasController::class, 'boostPrices'])->name('boost.prices');

    // ── Marketplace (publique) ───────────────────────────────────────────────
    Route::get('marketplace/partners',        [SaasController::class, 'listPartners'])->name('partners.index');
    Route::get('marketplace/partners/{slug}', [SaasController::class, 'showPartner'])->name('partners.show');

    // ── Routes authentifiées ─────────────────────────────────────────────────
    Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

        // Abonnements
        Route::post  ('subscriptions',         [SaasController::class, 'subscribe'])           ->name('subscriptions.create');
        Route::get   ('subscriptions/current', [SaasController::class, 'currentSubscription']) ->name('subscriptions.current');
        Route::delete('subscriptions/current', [SaasController::class, 'cancelSubscription'])  ->name('subscriptions.cancel');

        // Boost d'un bien
        Route::post('properties/{property}/boost', [SaasController::class, 'boostProperty'])
             ->middleware('role:owner|admin|agency')
             ->name('properties.boost');

        // Lead marketplace
        Route::post('marketplace/partners/{partner}/contact', [SaasController::class, 'contactPartner'])
             ->name('partners.contact');
    });
});


// ── app/Console/Commands/SaasScheduledJobs.php ────────────────────────────────

namespace App\Console\Commands;

use App\Services\Saas\BoostService;
use App\Services\Saas\SubscriptionService;
use Illuminate\Console\Command;

/**
 * Commande : Renouvellements d'abonnements et alertes d'expiration.
 * Planifier : $schedule->command('saas:process-renewals')->hourly();
 */
class ProcessSaasRenewals extends Command
{
    protected $signature   = 'saas:process-renewals {--dry-run}';
    protected $description = 'Renouvelle les abonnements, envoie les alertes d\'expiration et expire les abonnements past_due.';

    public function handle(SubscriptionService $service): int
    {
        if ($this->option('dry-run')) {
            $due     = \App\Models\UserSubscription::dueForRenewal()->count();
            $expiring= \App\Models\UserSubscription::expiringSoon(7)->count();
            $this->table(['Métrique', 'Valeur'], [
                ['À renouveler', $due],
                ['Expirant sous 7j', $expiring],
            ]);
            return self::SUCCESS;
        }

        $stats = $service->processRenewals();

        $this->table(['Opération', 'Résultat'], [
            ['Renouvelés',        $stats['renewed']],
            ['Échecs',            $stats['failed']],
            ['Alertes envoyées',  $stats['notified_expiring']],
        ]);

        if ($stats['failed'] > 0) {
            $this->warn("{$stats['failed']} renouvellement(s) échoué(s). Vérifier les logs.");
        }

        return self::SUCCESS;
    }
}


/**
 * Commande : Expiration des boosts terminés.
 * Planifier : $schedule->command('saas:expire-boosts')->daily();
 */
class ExpireBoosts extends Command
{
    protected $signature   = 'saas:expire-boosts';
    protected $description = 'Expire les boosts de visibilité terminés et recalcule les scores des biens.';

    public function handle(BoostService $service): int
    {
        $expired = $service->expireBoosts();
        $this->info("✅ {$expired} boost(s) expiré(s) — scores recalculés.");
        return self::SUCCESS;
    }
}

/*
|--------------------------------------------------------------------------
| Enregistrement dans routes/console.php (ou Kernel.php)
|--------------------------------------------------------------------------
|
| use Illuminate\Support\Facades\Schedule;
|
| Schedule::command('saas:process-renewals')->hourly();
| Schedule::command('saas:expire-boosts')->dailyAt('02:00');
|
*/
