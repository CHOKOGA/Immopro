<?php

namespace Tests\Feature\Saas;

use App\Models\CommissionConfig;
use App\Models\Property;
use App\Models\PropertyBoost;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\Saas\BoostService;
use App\Services\Saas\CommissionEngine;
use App\Services\Saas\PlanLimitGuard;
use App\Services\Saas\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Monétisation SaaS.
 *
 * Lance avec : php artisan test --filter=SaasTest
 */
class SaasTest extends TestCase
{
    use RefreshDatabase;

    private User             $owner;
    private User             $admin;
    private SubscriptionPlan $freePlan;
    private SubscriptionPlan $premiumPlan;
    private SubscriptionPlan $agencyPlan;
    private Property         $property;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        foreach (['admin', 'owner', 'buyer', 'agency'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->freePlan    = SubscriptionPlan::create(['code' => 'free',    'name' => 'Gratuit',  'target_role' => 'owner', 'price_monthly' => 0,      'max_properties' => 3,  'max_photos_per_property' => 5,  'boost_credits_monthly' => 0,  'trial_days' => 0]);
        $this->premiumPlan = SubscriptionPlan::create(['code' => 'premium', 'name' => 'Premium',  'target_role' => 'owner', 'price_monthly' => 15000,  'max_properties' => 10, 'max_photos_per_property' => 20, 'boost_credits_monthly' => 3,  'trial_days' => 7, 'has_analytics' => true, 'has_priority_review' => true]);
        $this->agencyPlan  = SubscriptionPlan::create(['code' => 'agency',  'name' => 'Agence',   'target_role' => 'agency','price_monthly' => 50000,  'max_properties' => -1, 'max_photos_per_property' => 50, 'boost_credits_monthly' => 10, 'trial_days' => 14]);

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'published',
            'price'        => 45_000_000,
            'listing_type' => 'sale',
            'city'         => 'Douala',
            'country_code' => 'CM',
        ]);
    }

    // =========================================================================
    // PLANS
    // =========================================================================

    /** @test */
    public function les_plans_sont_accessibles_publiquement(): void
    {
        $this->getJson('/api/v1/plans')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'price_monthly', 'features']]]);
    }

    /** @test */
    public function le_plan_actuel_est_indique_si_authentifie(): void
    {
        UserSubscription::factory()->create([
            'user_id'              => $this->owner->id,
            'plan_id'              => $this->premiumPlan->id,
            'status'               => 'active',
            'current_period_end'   => now()->addDays(20),
            'current_period_start' => now(),
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')->getJson('/api/v1/plans');

        $response->assertStatus(200);
        $this->assertEquals($this->premiumPlan->id, $response->json('current_plan_id'));
    }

    // =========================================================================
    // ABONNEMENTS
    // =========================================================================

    /** @test */
    public function un_proprietaire_peut_souscrire_au_plan_premium(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/subscriptions', [
                'plan_code'      => 'premium',
                'billing_cycle'  => 'monthly',
                'payment_method' => 'mtn_momo',
                'payment_phone'  => '+237670000001',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.plan', 'Premium')
            ->assertJsonPath('data.status', 'trial'); // 7 jours d'essai

        $this->assertDatabaseHas('user_subscriptions', [
            'user_id' => $this->owner->id,
            'plan_id' => $this->premiumPlan->id,
            'status'  => 'trial',
        ]);
    }

    /** @test */
    public function labonnement_annuel_offre_une_remise(): void
    {
        $monthly = $this->premiumPlan->price_monthly * 12;
        $yearly  = $this->premiumPlan->price_yearly;
        $discountPct = round((($monthly - $yearly) / $monthly) * 100, 0);

        $this->assertGreaterThan(0, $discountPct);
        $this->assertEquals($discountPct, $this->premiumPlan->yearly_discount_pct);
    }

    /** @test */
    public function labonnement_peut_etre_annule(): void
    {
        $subscription = UserSubscription::factory()->create([
            'user_id'              => $this->owner->id,
            'plan_id'              => $this->premiumPlan->id,
            'status'               => 'active',
            'auto_renew'           => true,
            'current_period_end'   => now()->addDays(15),
            'current_period_start' => now(),
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson('/api/v1/subscriptions/current', ['reason' => 'Trop cher'])
            ->assertStatus(200);

        $this->assertFalse($subscription->fresh()->auto_renew);
        $this->assertEquals('cancelled', $subscription->fresh()->status);
    }

    /** @test */
    public function les_credits_boost_sont_reinitialises_au_renouvellement(): void
    {
        $subscription = UserSubscription::factory()->create([
            'user_id'                 => $this->owner->id,
            'plan_id'                 => $this->premiumPlan->id,
            'status'                  => 'active',
            'boost_credits_remaining' => 1,
            'boost_credits_used'      => 2,
            'current_period_end'      => now()->addDays(30),
            'current_period_start'    => now(),
        ]);

        $subscription->renew();

        $this->assertEquals(0, $subscription->fresh()->boost_credits_used);
        $this->assertEquals(3, $subscription->fresh()->boost_credits_remaining); // reset au max du plan
    }

    // =========================================================================
    // GUARD DE LIMITES
    // =========================================================================

    /** @test */
    public function le_plan_gratuit_est_limite_a_3_annonces(): void
    {
        // Créer 3 biens publiés
        Property::factory()->count(3)->create([
            'owner_id' => $this->owner->id,
            'status'   => 'published',
        ]);

        $guard = app(PlanLimitGuard::class);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $guard->assertCanCreateProperty($this->owner);
    }

    /** @test */
    public function le_plan_premium_permet_10_annonces(): void
    {
        UserSubscription::factory()->create([
            'user_id'              => $this->owner->id,
            'plan_id'              => $this->premiumPlan->id,
            'status'               => 'active',
            'properties_used'      => 9,
            'current_period_end'   => now()->addDays(20),
            'current_period_start' => now(),
        ]);

        $guard = app(PlanLimitGuard::class);

        // 9/10 utilisés — ne doit pas lever d'exception
        $guard->assertCanCreateProperty($this->owner);
        $this->addToAssertionCount(1);
    }

    /** @test */
    public function le_plan_agence_est_illimite(): void
    {
        UserSubscription::factory()->create([
            'user_id'              => $this->owner->id,
            'plan_id'              => $this->agencyPlan->id,
            'status'               => 'active',
            'properties_used'      => 500,
            'current_period_end'   => now()->addDays(20),
            'current_period_start' => now(),
        ]);

        $guard = app(PlanLimitGuard::class);
        $guard->assertCanCreateProperty($this->owner); // ne doit pas lever d'exception
        $this->addToAssertionCount(1);
    }

    // =========================================================================
    // BOOSTS
    // =========================================================================

    /** @test */
    public function un_bien_peut_etre_booste(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/boost", [
                'type'          => 'featured',
                'duration_days' => 7,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'featured')
            ->assertJsonPath('data.duration_days', 7);

        // Le boost_score du bien doit être mis à jour
        $this->assertGreaterThan(0, $this->property->fresh()->boost_score);
        $this->assertTrue($this->property->fresh()->is_boosted);
    }

    /** @test */
    public function un_boost_via_credits_consomme_un_credit(): void
    {
        $subscription = UserSubscription::factory()->create([
            'user_id'                 => $this->owner->id,
            'plan_id'                 => $this->premiumPlan->id,
            'status'                  => 'active',
            'boost_credits_remaining' => 3,
            'current_period_end'      => now()->addDays(20),
            'current_period_start'    => now(),
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/boost", [
                'type'          => 'highlighted',
                'duration_days' => 7,
                'use_credits'   => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.used_credits', true);

        $this->assertEquals(2, $subscription->fresh()->boost_credits_remaining);
    }

    /** @test */
    public function le_boost_expire_et_reset_le_score(): void
    {
        $boost = PropertyBoost::factory()->create([
            'property_id'       => $this->property->id,
            'owner_id'          => $this->owner->id,
            'type'              => 'featured',
            'boost_score_added' => 100,
            'is_active'         => true,
            'starts_at'         => now()->subDays(8),
            'ends_at'           => now()->subDay(), // expiré hier
        ]);

        $this->property->update(['boost_score' => 100, 'is_boosted' => true]);

        $expired = app(BoostService::class)->expireBoosts();

        $this->assertEquals(1, $expired);
        $this->assertFalse($boost->fresh()->is_active);
        $this->assertFalse($this->property->fresh()->is_boosted);
    }

    // =========================================================================
    // MOTEUR DE COMMISSIONS
    // =========================================================================

    /** @test */
    public function le_taux_standard_de_3_pourcent_est_applique(): void
    {
        CommissionConfig::create([
            'name'         => 'Standard vente',
            'listing_type' => 'sale',
            'rate'         => 0.03,
            'min_amount'   => 0,
            'priority'     => 0,
            'is_active'    => true,
        ]);

        $result = app(CommissionEngine::class)->calculate($this->property, 45_000_000);

        $this->assertEquals(0.03, $result['rate']);
        $this->assertEquals(1_350_000, $result['amount']); // 3% × 45M
    }

    /** @test */
    public function la_regle_de_plus_haute_priorite_est_appliquee(): void
    {
        CommissionConfig::create(['name' => 'Standard', 'listing_type' => 'sale', 'rate' => 0.03, 'priority' => 0, 'is_active' => true, 'min_amount' => 0]);
        CommissionConfig::create(['name' => 'Douala',   'listing_type' => 'sale', 'rate' => 0.025,'priority' => 2, 'is_active' => true, 'min_amount' => 0, 'city' => 'Douala']);

        // La propriété est à Douala → règle priorité 2 doit s'appliquer
        $result = app(CommissionEngine::class)->calculate($this->property, 45_000_000);

        $this->assertEquals(0.025, $result['rate']);
        $this->assertEquals(1_125_000, $result['amount']); // 2.5% × 45M
    }

    /** @test */
    public function la_commission_minimale_est_appliquee(): void
    {
        CommissionConfig::create([
            'name'         => 'Standard',
            'listing_type' => 'sale',
            'rate'         => 0.03,
            'min_amount'   => 500_000, // min 500 000 XAF
            'priority'     => 0,
            'is_active'    => true,
        ]);

        // Bien à 5M XAF → 3% = 150 000 XAF, mais min = 500 000 XAF
        $result = app(CommissionEngine::class)->calculate(
            Property::factory()->create(['owner_id' => $this->owner->id, 'price' => 5_000_000, 'listing_type' => 'sale']),
            5_000_000
        );

        $this->assertEquals(500_000, $result['amount']); // minimum appliqué
    }

    // =========================================================================
    // MARKETPLACE
    // =========================================================================

    /** @test */
    public function les_partenaires_verifies_sont_listes_publiquement(): void
    {
        \App\Models\MarketplacePartner::factory()->count(3)->create(['is_verified' => true, 'is_active' => true, 'type' => 'notaire']);
        \App\Models\MarketplacePartner::factory()->count(2)->create(['is_verified' => false, 'type' => 'notaire']);

        $this->getJson('/api/v1/marketplace/partners?type=notaire')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data.data'); // seulement les vérifiés
    }

    /** @test */
    public function un_lead_peut_etre_envoye_a_un_partenaire(): void
    {
        $partner = \App\Models\MarketplacePartner::factory()->create(['is_verified' => true, 'is_active' => true]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/marketplace/partners/{$partner->id}/contact", [
                'contact_name'  => 'Jean Kouassi',
                'contact_phone' => '+237670000001',
                'message'       => 'Bonjour, je souhaite faire authentifier un titre foncier.',
            ])
            ->assertStatus(201);

        $this->assertEquals(1, $partner->fresh()->leads_count);
    }
}
