<?php

namespace Tests\Feature\Analytics;

use App\Models\AnalyticsDailySnapshot;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\PropertyAnalytics;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ExcelExportService;
use App\Services\Analytics\PropertyAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests complémentaires du module Analytics.
 * Couvre le dashboard propriétaire, les exports et les alertes admin.
 *
 * Lance avec : php artisan test --filter=AnalyticsSupplementTest
 */
class AnalyticsSupplementTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $admin;
    private User     $legal;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'owner', 'buyer', 'legal'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');
        $this->legal = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');

        $this->property = Property::factory()->create([
            'owner_id' => $this->owner->id,
            'status'   => 'published',
            'price'    => 45_000_000,
            'city'     => 'Douala',
        ]);
    }

    // =========================================================================
    // DASHBOARD PROPRIÉTAIRE
    // =========================================================================

    /** @test */
    public function le_dashboard_proprietaire_retourne_les_bonnes_metriques(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/v1/owner/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'portfolio' => ['total', 'published', 'reserved', 'sold', 'draft'],
                    'traffic'   => ['total_views', 'views_7d', 'views_trend_pct', 'views_by_day'],
                    'conversions' => ['active_reservations', 'completed_transactions'],
                    'revenue'   => ['total_net', 'currency'],
                ],
            ]);
    }

    /** @test */
    public function les_analytics_dun_bien_sont_calculees_correctement(): void
    {
        // Simuler des vues
        for ($i = 0; $i < 10; $i++) {
            \App\Models\PropertyView::create([
                'property_id' => $this->property->id,
                'session_id'  => "session_{$i}",
                'viewed_at'   => now()->subDays(rand(0, 15)),
            ]);
        }

        $service   = app(PropertyAnalyticsService::class);
        $analytics = $service->refresh($this->property);

        $this->assertEquals(10, $analytics->views_total);
        $this->assertGreaterThanOrEqual(0, $analytics->views_last_7d);
        $this->assertEquals($this->property->owner_id, $analytics->owner_id);
    }

    /** @test */
    public function un_proprietaire_ne_peut_pas_voir_les_analytics_dun_autre_bien(): void
    {
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $otherOwner->assignRole('owner');
        $otherProperty = Property::factory()->create(['owner_id' => $otherOwner->id]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/owner/properties/{$otherProperty->id}/analytics")
            ->assertStatus(403);
    }

    /** @test */
    public function le_taux_de_conversion_est_calcule_correctement(): void
    {
        // 100 vues
        for ($i = 0; $i < 100; $i++) {
            \App\Models\PropertyView::create([
                'property_id' => $this->property->id,
                'session_id'  => "sess_{$i}",
                'viewed_at'   => now(),
            ]);
        }

        // 3 réservations
        \App\Models\Reservation::factory()->count(3)->create([
            'property_id'   => $this->property->id,
            'buyer_id'      => User::factory()->create()->id,
            'property_price'=> $this->property->price,
            'expires_at'    => now()->addHours(48),
        ]);

        $analytics = app(PropertyAnalyticsService::class)->refresh($this->property);

        $this->assertEquals(3.0, $analytics->conversion_rate); // 3/100 * 100
    }

    // =========================================================================
    // DASHBOARD ADMIN
    // =========================================================================

    /** @test */
    public function le_dashboard_admin_retourne_les_kpis_corrects(): void
    {
        // Créer quelques transactions
        PaymentTransaction::factory()->count(5)->create([
            'status'       => 'completed',
            'amount'       => 10_000_000,
            'platform_fee' => 300_000,
            'net_amount'   => 9_700_000,
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard?period=30d');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'kpis'    => ['revenue', 'revenue_trend', 'properties_published'],
                    'revenue' => ['total', 'commissions', 'daily', 'by_provider'],
                    'legal'   => ['approval_rate', 'avg_decision_hours', 'sla_compliance_rate'],
                    'users'   => ['new_by_day'],
                ],
            ]);

        // Le total des revenus doit être correct (5 × 10M)
        $this->assertEquals(50_000_000, $response->json('data.kpis.revenue'));
    }

    /** @test */
    public function les_alertes_sont_generees_pour_les_sla_depasses(): void
    {
        \App\Models\LegalReview::factory()->create([
            'status'       => 'escalated',
            'property_id'  => $this->property->id,
            'submitted_by' => $this->owner->id,
            'sla_deadline' => now()->subHour(),
            'sla_breached' => true,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard/alerts');

        $response->assertStatus(200);
        $alerts = $response->json('data');
        $this->assertNotEmpty($alerts);
        $this->assertEquals('critical', $alerts[0]['severity']);
    }

    /** @test */
    public function le_cache_est_utilise_pour_le_dashboard_admin(): void
    {
        Cache::shouldReceive('remember')
            ->once()
            ->andReturn(['kpis' => [], 'revenue' => [], 'legal' => [], 'users' => []]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard?period=30d');
    }

    // =========================================================================
    // DASHBOARD CONSEILLER
    // =========================================================================

    /** @test */
    public function le_dashboard_conseiller_affiche_sa_charge(): void
    {
        $review = \App\Models\LegalReview::factory()->create([
            'property_id'  => $this->property->id,
            'submitted_by' => $this->owner->id,
            'assigned_to'  => $this->legal->id,
            'status'       => 'in_review',
            'sla_deadline' => now()->addHours(10),
        ]);

        $response = $this->actingAs($this->legal, 'sanctum')
            ->getJson('/api/v1/legal/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'queue'       => ['total', 'urgent', 'sla_at_risk'],
                    'performance' => ['total_decided', 'approved', 'avg_hours'],
                    'recent',
                ],
            ]);

        $this->assertEquals(1, $response->json('data.queue.total'));
    }

    // =========================================================================
    // SNAPSHOTS & EXPORTS
    // =========================================================================

    /** @test */
    public function le_snapshot_quotidien_est_genere_correctement(): void
    {
        $service  = app(AnalyticsService::class);
        $snapshot = $service->generateDailySnapshot(now()->toDateString());

        $this->assertInstanceOf(AnalyticsDailySnapshot::class, $snapshot);
        $this->assertEquals(now()->toDateString(), $snapshot->snapshot_date->toDateString());
    }

    /** @test */
    public function lexport_excel_est_genere_et_telecharge(): void
    {
        PaymentTransaction::factory()->count(3)->create([
            'status'       => 'completed',
            'completed_at' => now(),
            'amount'       => 5_000_000,
            'platform_fee' => 150_000,
            'net_amount'   => 4_850_000,
        ]);

        $from = now()->subMonth()->format('Y-m-d');
        $to   = now()->format('Y-m-d');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->get("/api/v1/admin/analytics/export-excel?from={$from}&to={$to}");

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'spreadsheetml',
            $response->headers->get('Content-Type') ?? ''
        );
    }

    /** @test */
    public function lexport_est_reserve_a_ladmin(): void
    {
        $from = now()->subMonth()->format('Y-m-d');
        $to   = now()->format('Y-m-d');

        $this->actingAs($this->owner, 'sanctum')
            ->get("/api/v1/admin/analytics/export-excel?from={$from}&to={$to}")
            ->assertStatus(403);
    }
}
