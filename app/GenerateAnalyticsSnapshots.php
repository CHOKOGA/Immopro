<?php

namespace App\Console\Commands;

use App\Services\Analytics\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Commande : Génère les snapshots analytics journaliers.
 * À planifier chaque nuit à 00:05.
 *
 *   $schedule->command('analytics:generate-snapshots')->dailyAt('00:05');
 *
 * Peut aussi être lancée manuellement pour backfiller une période :
 *   php artisan analytics:generate-snapshots --date=2025-01-15
 *   php artisan analytics:generate-snapshots --backfill=30
 */
class GenerateAnalyticsSnapshots extends Command
{
    protected $signature = 'analytics:generate-snapshots
                            {--date=  : Date spécifique (YYYY-MM-DD, défaut: hier)}
                            {--backfill= : Nombre de jours à recalculer en arrière}
                            {--dry-run : Simuler sans écrire}';

    protected $description = 'Génère les snapshots analytics journaliers pré-agrégés.';

    public function handle(AnalyticsService $service): int
    {
        $isDryRun = $this->option('dry-run');

        // Déterminer les dates à traiter
        if ($backfill = $this->option('backfill')) {
            $dates = collect(range(1, (int) $backfill))
                ->map(fn($d) => now()->subDays($d));
        } elseif ($date = $this->option('date')) {
            $dates = collect([Carbon::parse($date)]);
        } else {
            $dates = collect([now()->subDay()]); // par défaut : hier
        }

        $this->info("📊 Génération de {$dates->count()} snapshot(s)...");
        $bar = $this->output->createProgressBar($dates->count());

        $stats = ['global' => 0, 'properties' => 0, 'errors' => 0];

        foreach ($dates as $date) {
            try {
                if (! $isDryRun) {
                    $service->generateDailySnapshot($date);
                    $propCount = $service->generatePropertySnapshots($date);
                    $stats['properties'] += $propCount;
                    $stats['global']++;
                }
                $bar->advance();
            } catch (\Throwable $e) {
                $this->newLine();
                $this->error("Erreur pour {$date->toDateString()} : " . $e->getMessage());
                $stats['errors']++;
            }
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(
            ['Métrique', 'Valeur'],
            [
                ['Snapshots globaux générés', $stats['global']],
                ['Snapshots propriétés générés', $stats['properties']],
                ['Erreurs', $stats['errors']],
            ]
        );

        // Invalider le cache admin après génération
        if (! $isDryRun && $stats['global'] > 0) {
            app(AnalyticsService::class)->invalidateCache('admin');
            $this->line('✅ Cache admin invalidé.');
        }

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
