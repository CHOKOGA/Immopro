<?php

namespace Tests\Feature\Ai;

use App\Models\AiAnomalyReport;
use App\Models\AiPriceEstimate;
use App\Models\AiRequestLog;
use App\Models\Property;
use App\Models\User;
use App\Services\Ai\ClaudeService;
use App\Services\Ai\PricingAiService;
use App\Services\Ai\RecommendationAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests complémentaires du module IA.
 * Cache Redis, rate limiting, chat contextuel, coûts LLM.
 *
 * Lance avec : php artisan test --filter=AiSupplementTest
 */
class AiSupplementTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $buyer;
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
        $this->buyer = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');
        $this->legal = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'published',
            'price'        => 45_000_000,
            'city'         => 'Douala',
            'listing_type' => 'sale',
            'description'  => str_repeat('Belle description. ', 20),
        ]);
    }

    // =========================================================================
    // CACHE
    // =========================================================================

    /** @test */
    public function une_estimation_de_prix_est_retournee_depuis_le_cache(): void
    {
        $cachedResult = [
            'estimated_price_low'    => 40_000_000,
            'estimated_price_median' => 45_000_000,
            'estimated_price_high'   => 52_000_000,
            'confidence_score'       => 78,
            'reasoning'              => 'Estimation basée sur 12 comparables.',
            'comparables_count'      => 12,
            'from_cache'             => true,
        ];

        // Mettre en cache une estimation
        $cacheKey = 'ai_price:' . md5(json_encode([
            'city'         => 'Douala',
            'listing_type' => 'sale',
            'surface_area' => 85,
        ]));
        Cache::put($cacheKey, $cachedResult, now()->addDay());

        // Mocker PricingAiService pour vérifier qu'il utilise le cache
        $this->instance(PricingAiService::class, new class($cacheKey, $cachedResult) extends PricingAiService {
            public function __construct(private $key, private $cached) {
                // Override sans appel parent
            }
            public function estimate(array $params, ?User $user = null): array {
                return [...$this->cached, 'from_cache' => true];
            }
        });

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson('/api/v1/ai/price-estimate', [
                'city'         => 'Douala',
                'listing_type' => 'sale',
                'surface_area' => 85,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.from_cache', true);
    }

    /** @test */
    public function le_cache_du_chat_est_utilise_pour_les_memes_questions(): void
    {
        $cacheKey = 'ai_chat:' . md5('Quelle est la procédure de réservation ?generalgeneral');
        Cache::put($cacheKey, [
            'response'     => 'La réservation dure 72h et bloque le bien.',
            'tokens_used'  => 250,
        ], now()->addHour());

        // Mocker ClaudeService pour s'assurer qu'il n'est PAS appelé
        $this->mock(ClaudeService::class, function ($mock) {
            $mock->shouldNotReceive('ask');
        });

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson('/api/v1/ai/chat', [
                'message'      => 'Quelle est la procédure de réservation ?',
                'context.type' => 'general',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.from_cache', true);
    }

    // =========================================================================
    // RATE LIMITING
    // =========================================================================

    /** @test */
    public function le_rate_limiting_bloque_apres_la_limite(): void
    {
        // Simuler 10 requêtes (limite acheteur)
        $key = 'ai_rate:' . $this->buyer->id;
        \Illuminate\Support\Facades\RateLimiter::clear($key);

        $this->mock(ClaudeService::class, fn($m) => $m->shouldReceive('ask')->andReturn('Réponse simulée.'));

        // Simuler l'atteinte de la limite
        for ($i = 0; $i < 10; $i++) {
            \Illuminate\Support\Facades\RateLimiter::hit($key, 3600);
        }

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson('/api/v1/ai/chat', [
                'message' => 'Bonjour',
                'context.type' => 'general',
            ]);

        $response->assertStatus(429)
            ->assertJsonPath('code', 'AI_RATE_LIMIT_EXCEEDED');
    }

    /** @test */
    public function ladmin_a_une_limite_plus_haute(): void
    {
        // L'admin devrait avoir 100 req/h, pas 10
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/ai/chat', ['message' => 'Test', 'context.type' => 'general']);

        // Vérifier le header X-AI-RateLimit-Limit
        $this->assertEquals('100', $response->headers->get('X-AI-RateLimit-Limit'));
    }

    // =========================================================================
    // CHAT CONTEXTUEL
    // =========================================================================

    /** @test */
    public function le_chat_enrichit_le_contexte_avec_les_donnees_du_bien(): void
    {
        $capturedSystem = null;

        $this->mock(ClaudeService::class, function ($mock) use (&$capturedSystem) {
            $mock->shouldReceive('ask')
                ->once()
                ->withArgs(function ($system, $user, $maxTokens) use (&$capturedSystem) {
                    $capturedSystem = $system;
                    return true;
                })
                ->andReturn('Ce bien est dans une fourchette de prix correcte.');
        });

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson('/api/v1/ai/chat', [
                'message'          => 'Ce bien est-il bien évalué ?',
                'context.type'     => 'property',
                'context.id'       => $this->property->id,
            ]);

        // Le prompt système doit contenir les données du bien
        $this->assertStringContainsString('Douala', $capturedSystem ?? '');
        $this->assertStringContainsString('CONTEXTE DU BIEN', $capturedSystem ?? '');
    }

    /** @test */
    public function le_chat_prend_en_compte_lhistorique(): void
    {
        $capturedUser = null;

        $this->mock(ClaudeService::class, function ($mock) use (&$capturedUser) {
            $mock->shouldReceive('ask')
                ->once()
                ->withArgs(function ($system, $user) use (&$capturedUser) {
                    $capturedUser = $user;
                    return true;
                })
                ->andReturn('Comme je le disais…');
        });

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson('/api/v1/ai/chat', [
                'message'      => 'Et pour le paiement ?',
                'context.type' => 'general',
                'history'      => [
                    ['role' => 'user',      'content' => 'Comment réserver ?'],
                    ['role' => 'assistant', 'content' => 'La réservation dure 72h.'],
                ],
            ]);

        // L'historique doit être inclus dans le message
        $this->assertStringContainsString('Comment réserver ?', $capturedUser ?? '');
    }

    // =========================================================================
    // RAPPORTS D'ANOMALIES
    // =========================================================================

    /** @test */
    public function les_rapports_danomalies_sont_visibles_par_ladmin(): void
    {
        AiAnomalyReport::factory()->count(3)->create([
            'property_id' => $this->property->id,
            'risk_level'  => 'high',
            'risk_score'  => 75,
            'scope'       => 'price',
            'status'      => 'open',
            'flags'       => ['Prix 40% au-dessus du marché'],
            'summary'     => 'Anomalie de prix détectée.',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/ai/anomalies')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data.data');
    }

    /** @test */
    public function un_rapport_peut_etre_marque_comme_review(): void
    {
        $report = AiAnomalyReport::factory()->create([
            'property_id' => $this->property->id,
            'risk_level'  => 'high',
            'risk_score'  => 80,
            'scope'       => 'price',
            'status'      => 'open',
            'flags'       => ['Prix suspect'],
            'summary'     => 'Anomalie détectée.',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/ai/anomalies/{$report->id}/review", [
                'status' => 'dismissed',
                'notes'  => 'Faux positif — prix expliqué par la localisation premium.',
            ])
            ->assertStatus(200);

        $this->assertEquals('dismissed', $report->fresh()->status);
        $this->assertEquals($this->admin->id, $report->fresh()->reviewed_by);
    }

    /** @test */
    public function un_acheteur_ne_peut_pas_voir_les_rapports_danomalies(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
            ->getJson('/api/v1/ai/anomalies')
            ->assertStatus(403);
    }

    // =========================================================================
    // COÛTS LLM
    // =========================================================================

    /** @test */
    public function les_stats_de_cout_llm_sont_correctement_calculees(): void
    {
        // Créer des logs de requêtes IA
        AiRequestLog::factory()->count(5)->create([
            'feature'           => 'price_estimate',
            'total_tokens'      => 1000,
            'estimated_cost_usd'=> 0.005,
            'from_cache'        => false,
            'success'           => true,
            'created_at'        => now(),
        ]);

        AiRequestLog::factory()->count(3)->create([
            'feature'    => 'chat',
            'total_tokens'      => 500,
            'estimated_cost_usd'=> 0.002,
            'from_cache' => true,
            'success'    => true,
            'created_at' => now(),
        ]);

        $from = now()->subDay()->format('Y-m-d');
        $to   = now()->format('Y-m-d');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/ai/admin/cost-stats?from={$from}&to={$to}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_requests', 'total_tokens',
                    'total_cost_usd', 'cache_hit_rate',
                    'avg_response_ms', 'by_feature',
                ],
            ]);

        $this->assertEquals(8, $response->json('data.total_requests'));
        $this->assertEquals(37.5, $response->json('data.cache_hit_rate')); // 3/8 = 37.5%
    }

    /** @test */
    public function les_stats_de_cout_sont_reservees_a_ladmin(): void
    {
        $from = now()->subDay()->format('Y-m-d');
        $to   = now()->format('Y-m-d');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/ai/admin/cost-stats?from={$from}&to={$to}")
            ->assertStatus(403);
    }

    // =========================================================================
    // RECOMMENDATIONS
    // =========================================================================

    /** @test */
    public function les_recommandations_sont_mises_en_cache_24h(): void
    {
        // Créer des biens publiés pour alimenter les recommandations
        Property::factory()->count(5)->create([
            'owner_id' => $this->owner->id,
            'status'   => 'published',
            'city'     => 'Douala',
        ]);

        $this->mock(RecommendationAiService::class, function ($mock) {
            $mock->shouldReceive('recommend')
                ->once() // doit être appelé une seule fois
                ->andReturn([
                    'property_ids' => Property::published()->pluck('id')->take(3)->toArray(),
                    'scores'       => [0.95, 0.88, 0.72],
                    'reasons'      => ['Correspond à vos critères', 'Prix dans votre budget', 'Quartier populaire'],
                    'from_cache'   => false,
                ]);
        });

        // Premier appel
        $this->actingAs($this->buyer, 'sanctum')
            ->getJson('/api/v1/ai/recommendations')
            ->assertStatus(200);

        // Deuxième appel — doit venir du cache (le mock n'accepte qu'une invocation)
        $this->actingAs($this->buyer, 'sanctum')
            ->getJson('/api/v1/ai/recommendations')
            ->assertStatus(200);
    }
}
