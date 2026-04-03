<?php

namespace Tests\Feature\Analytics;

use App\Models\AnalyticsDailySnapshot;
use App\Models\LegalReview;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Dashboards & Analytics.
 *
 * Lance avec : php artisan test --filter=AnalyticsTest
 */
class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private User $legal;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'owner', 'buyer', 'legal'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');
        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->legal = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');
    }

    // =========================================================================
    // ENDPOINTS DASHBOARD
    // =========================================================================

    /** @test */
    public function ladmin_peut_acceder_au_dashboard_global(): void
    {
        // Créer quelques données
        Property::factory()->count(5)->create(['owner_id' => $this->owner->id, 'status' => 'published']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'today'          => ['revenue', 'new_properties', 'new_users'],
                    'this_month'     => ['revenue', 'validation_rate', 'conversion_rate'],
                    'revenue_chart',
                    'properties_chart',
                    'totals'         => ['properties', 'users', 'transactions'],
                ],
            ]);
    }

    /** @test */
    public function le_proprietaire_ne_peut_pas_acceder_au_dashboard_admin(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);
    }

    /** @test */
    public function le_proprietaire_accede_a_son_propre_dashboard(): void
    {
        Property::factory()->count(3)->create([
            'owner_id' => $this->owner->id,
            'status'   => 'published',
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/v1/owner/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'portfolio'        => ['total', 'by_status', 'total_value'],
                    'performance_30d',
                    'views_chart',
                    'top_properties',
                    'revenues'         => ['total', 'this_month', 'pending'],
                    'active_reservations',
                ],
            ]);
    }

    /** @test */
    public function le_conseiller_accede_a_son_dashboard_juridique(): void
    {
        $response = $this->actingAs($this->legal, 'sanctum')
            ->getJson('/api/v1/legal/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'workload'     => ['queued', 'in_review', 'sla_at_risk'],
                    'performance'  => ['avg_duration_h', 'approval_rate', 'sla_breach_rate'],
                    'next_deadlines',
                ],
            ]);
    }

    /** @test */
    public function les_metriques_live_sont_retournees_correctement(): void
    {
        Property::factory()->count(3)->create(['owner_id' => $this->owner->id, 'status' => 'published']);
        Property::factory()->count(2)->create(['owner_id' => $this->owner->id, 'status' => 'reserved']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard/live');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'published_properties', 'reserved_properties',
                    'active_reservations', 'pending_reviews',
                    'sla_at_risk', 'escalated_reviews',
                ],
            ]);

        $this->assertEquals(3, $response->json('data.published_properties'));
        $this->assertEquals(2, $response->json('data.reserved_properties'));
    }

    /** @test */
    public function les_statistiques_publiques_sont_accessibles_sans_auth(): void
    {
        Property::factory()->count(10)->create(['owner_id' => $this->owner->id, 'status' => 'published']);

        $this->getJson('/api/v1/stats/public')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['properties_published', 'total_users', 'cities_covered', 'transactions_volume'],
            ]);
    }

    // =========================================================================
    // SNAPSHOTS ANALYTIQUES
    // =========================================================================

    /** @test */
    public function le_snapshot_journalier_est_correctement_genere(): void
    {
        $yesterday = now()->subDay();

        // Créer des données pour hier
        Property::factory()->count(2)->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'published',
            'published_at' => $yesterday,
        ]);
        Property::factory()->count(1)->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'sold',
            'sold_at'      => $yesterday,
        ]);

        $service  = app(AnalyticsService::class);
        $snapshot = $service->generateDailySnapshot($yesterday);

        $this->assertInstanceOf(AnalyticsDailySnapshot::class, $snapshot);
        $this->assertEquals($yesterday->toDateString(), $snapshot->snapshot_date->toDateString());
        $this->assertEquals(2, $snapshot->properties_published);
        $this->assertEquals(1, $snapshot->properties_sold);
    }

    /** @test */
    public function le_snapshot_est_idempotent_via_update_or_create(): void
    {
        $date = now()->subDays(2);

        $service = app(AnalyticsService::class);
        $service->generateDailySnapshot($date);
        $service->generateDailySnapshot($date); // deuxième appel — ne doit pas créer de doublon

        $this->assertEquals(1, AnalyticsDailySnapshot::where('snapshot_date', $date->toDateString())->count());
    }

    /** @test */
    public function le_taux_de_validation_est_calcule_correctement(): void
    {
        $property = Property::factory()->create(['owner_id' => $this->owner->id]);

        // 8 dossiers complétés : 6 approuvés, 2 rejetés → taux = 75%
        LegalReview::factory()->count(6)->create([
            'property_id' => $property->id,
            'submitted_by'=> $this->owner->id,
            'status'      => 'completed',
            'decision'    => 'approved',
            'decided_at'  => now()->subDays(5),
        ]);
        LegalReview::factory()->count(2)->create([
            'property_id' => $property->id,
            'submitted_by'=> $this->owner->id,
            'status'      => 'completed',
            'decision'    => 'rejected',
            'decided_at'  => now()->subDays(3),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard');

        $validationRate = $response->json('data.this_month.validation_rate');
        $this->assertEquals(75.0, $validationRate);
    }

    // =========================================================================
    // CACHE
    // =========================================================================

    /** @test */
    public function le_dashboard_admin_est_mis_en_cache(): void
    {
        Cache::spy();

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/dashboard');

        Cache::shouldHaveReceived('remember')
            ->with('analytics:admin:dashboard', 300, \Closure::class)
            ->once();
    }

    /** @test */
    public function le_cache_peut_etre_invalide_manuellement(): void
    {
        Cache::put('analytics:admin:dashboard', ['test' => true], 300);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/dashboard/cache/invalidate', ['scope' => 'admin'])
            ->assertStatus(200);

        $this->assertNull(Cache::get('analytics:admin:dashboard'));
    }

    // =========================================================================
    // EXPORTS
    // =========================================================================

    /** @test */
    public function lexport_excel_proprietaire_retourne_un_fichier(): void
    {
        // Créer des snapshots pour la période
        AnalyticsPropertySnapshot::factory()->count(5)->create([
            'owner_id'      => $this->owner->id,
            'snapshot_date' => now()->subDays(rand(1, 30)),
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/v1/owner/reports/export?from=' . now()->subMonth()->format('Y-m-d') . '&to=' . now()->format('Y-m-d'));

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /** @test */
    public function le_rapport_mensuel_est_refuse_pour_le_mois_courant(): void
    {
        // Avant le 25 du mois, le rapport du mois courant n'est pas disponible
        if (now()->day >= 25) {
            $this->markTestSkipped('Test non applicable après le 25 du mois.');
        }

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/monthly?month=' . now()->format('Y-m'))
            ->assertStatus(422);
    }
}
