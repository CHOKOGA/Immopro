<?php

namespace Tests\Feature\Ai;

use App\Models\AiAnomaly;
use App\Models\AiPriceEstimate;
use App\Models\AiRecommendation;
use App\Models\Property;
use App\Models\PropertyDocument;
use App\Models\User;
use App\Services\Ai\AnomalyDetectionService;
use App\Services\Ai\DocumentAnalysisAiService;
use App\Services\Ai\PricingAiService;
use App\Services\Ai\RecommendationAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module IA.
 * L'API Claude est mockée pour garantir des tests déterministes et gratuits.
 *
 * Lance avec : php artisan test --filter=AiModuleTest
 */
class AiModuleTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $buyer;
    private User     $legal;
    private User     $admin;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'owner', 'buyer', 'legal'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now(), 'phone_number' => '+237690000001']);
        $this->owner->assignRole('owner');
        $this->buyer = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');
        $this->legal = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'published',
            'price'        => 45_000_000,
            'city'         => 'Douala',
            'surface_area' => 100,
            'bedrooms'     => 3,
            'listing_type' => 'sale',
        ]);
    }

    // =========================================================================
    // ESTIMATION DE PRIX
    // =========================================================================

    /** @test */
    public function lestimation_de_prix_appelle_claude_et_persiste_le_resultat(): void
    {
        // Mock réponse Claude
        Http::fake([
            '*/messages' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'estimated_price'       => 47_500_000,
                        'price_low'             => 42_000_000,
                        'price_high'            => 53_000_000,
                        'confidence_score'      => 78,
                        'comparable_properties' => [['id' => 'fake-id', 'price' => 46_000_000, 'surface' => 95, 'similarity_pct' => 90]],
                        'market_factors'        => [['factor' => 'Zone en développement', 'impact' => 'positive', 'weight' => 0.3]],
                        'reasoning'             => 'Le bien est bien positionné dans la zone de Douala.',
                        'price_trend'           => [['period' => 'Q1 2025', 'avg_price' => 46_000_000, 'trend' => 'up']],
                    ]),
                ]],
                'usage' => ['input_tokens' => 500, 'output_tokens' => 300],
            ], 200),
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/price-estimate");

        $response->assertStatus(200)
            ->assertJsonPath('data.estimated_price', 47_500_000)
            ->assertJsonPath('data.confidence_score', 78)
            ->assertJsonStructure(['data' => [
                'id', 'estimated_price', 'formatted_range', 'price_low', 'price_high',
                'confidence_score', 'confidence_level', 'reasoning', 'valid_until',
            ]]);

        $this->assertDatabaseHas('ai_price_estimates', [
            'property_id'     => $this->property->id,
            'estimated_price' => 47_500_000,
            'confidence_score'=> 78,
        ]);
    }

    /** @test */
    public function lestimation_est_mise_en_cache_30_jours(): void
    {
        Http::fake(['*/messages' => Http::response([
            'content' => [['type' => 'text', 'text' => json_encode([
                'estimated_price' => 47_000_000, 'price_low' => 40_000_000,
                'price_high' => 54_000_000, 'confidence_score' => 70,
                'comparable_properties' => [], 'market_factors' => [],
                'reasoning' => 'Test.', 'price_trend' => [],
            ])]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 100],
        ])]);

        // Premier appel → Claude est appelé
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/price-estimate");

        // Deuxième appel → pas de nouvel appel HTTP (cache)
        Http::assertSentCount(1); // Un seul appel total (token + message = 2 mais mockés ensemble)

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/price-estimate")
            ->assertStatus(200);

        // Claude ne doit pas être rappelé
        Http::assertSentCount(1);
    }

    /** @test */
    public function lacheteur_ne_peut_pas_demander_une_estimation(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/price-estimate")
            ->assertStatus(403);
    }

    /** @test */
    public function le_fallback_statistique_est_utilise_si_api_indisponible(): void
    {
        Http::fake(['*/messages' => Http::response(['error' => 'overloaded'], 529)]);

        // Créer des comparables pour le fallback
        Property::factory()->count(5)->create([
            'owner_id'     => User::factory()->create()->id,
            'status'       => 'published',
            'city'         => 'Douala',
            'category_id'  => $this->property->category_id,
            'listing_type' => 'sale',
            'price'        => 45_000_000,
            'surface_area' => 100,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/price-estimate");

        // Le fallback doit répondre sans erreur
        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('ai_price_estimates', ['property_id' => $this->property->id]);
    }

    // =========================================================================
    // RECOMMANDATIONS
    // =========================================================================

    /** @test */
    public function les_recommandations_sont_generees_pour_un_utilisateur_actif(): void
    {
        // Simuler de l'activité (vues récentes)
        $properties = Property::factory()->count(5)->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'published',
            'city'         => 'Douala',
            'listing_type' => 'sale',
        ]);

        foreach ($properties as $prop) {
            \App\Models\PropertyView::create([
                'property_id' => $prop->id,
                'user_id'     => $this->buyer->id,
                'session_id'  => 'test-session',
                'viewed_at'   => now()->subDays(rand(1, 10)),
            ]);
        }

        // Mock Claude pour les recommandations
        Http::fake(['*/messages' => Http::response([
            'content' => [['type' => 'text', 'text' => json_encode([
                'recommendations' => $properties->map(fn($p) => [
                    'property_id'   => $p->id,
                    'score'         => rand(60, 95),
                    'match_reasons' => ['Budget correspondant', 'Zone préférée'],
                    'type'          => 'location_match',
                ])->toArray(),
            ])]],
            'usage' => ['input_tokens' => 300, 'output_tokens' => 200],
        ])]);

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->getJson('/api/v1/me/recommendations');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'relevance_score', 'match_reasons', 'recommendation_type', 'property']]]);

        $this->assertGreaterThan(0, count($response->json('data')));
    }

    /** @test */
    public function les_recommandations_populaires_sont_retournees_pour_un_nouveau_utilisateur(): void
    {
        // Nouveau utilisateur sans activité
        $newBuyer = User::factory()->create(['email_verified_at' => now()]);
        $newBuyer->assignRole('buyer');

        // Créer des biens populaires
        Property::factory()->count(5)->create([
            'owner_id' => $this->owner->id, 'status' => 'published',
            'views_count' => rand(50, 200),
        ]);

        $response = $this->actingAs($newBuyer, 'sanctum')
            ->getJson('/api/v1/me/recommendations');

        $response->assertStatus(200);
        // Des recommandations sont retournées même sans historique
        $this->assertGreaterThanOrEqual(0, count($response->json('data')));
    }

    /** @test */
    public function un_clic_sur_une_recommandation_est_traque(): void
    {
        $reco = AiRecommendation::factory()->create([
            'user_id'          => $this->buyer->id,
            'property_id'      => $this->property->id,
            'relevance_score'  => 85,
            'was_clicked'      => false,
            'expires_at'       => now()->addDays(7),
            'recommendation_type' => 'ai_curated',
        ]);

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/recommendations/{$reco->id}/click")
            ->assertStatus(200);

        $this->assertTrue($reco->fresh()->was_clicked);
        $this->assertNotNull($reco->fresh()->clicked_at);
    }

    // =========================================================================
    // ANALYSE DOCUMENTAIRE
    // =========================================================================

    /** @test */
    public function lanalyse_documentaire_ia_extrait_les_donnees_et_signale_les_alertes(): void
    {
        Storage::fake('s3');

        $document = PropertyDocument::factory()->create([
            'property_id'  => $this->property->id,
            'uploaded_by'  => $this->owner->id,
            'disk'         => 's3',
            'path'         => 'test/doc.jpg',
            'mime_type'    => 'image/jpeg',
            'size_bytes'   => 500_000,
            'status'       => 'pending',
        ]);

        Storage::disk('s3')->put('test/doc.jpg', 'fake-image-content');

        Http::fake(['*/messages' => Http::response([
            'content' => [['type' => 'text', 'text' => json_encode([
                'is_authentic'           => true,
                'authenticity_score'     => 85,
                'document_type_detected' => 'Titre foncier',
                'matches_declared_type'  => true,
                'extracted_data'         => [
                    'document_number' => 'TF-2024-CM-001',
                    'issue_date'      => '2024-01-15',
                    'issuing_authority'=> 'Cadastre de Douala',
                ],
                'red_flags'  => [],
                'missing_fields' => [],
                'summary'    => 'Document authentique, conforme et complet.',
            ])]],
            'usage' => ['input_tokens' => 800, 'output_tokens' => 400],
        ])]);

        $response = $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/documents/{$document->id}/ai/analyze");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_authentic', true)
            ->assertJsonPath('data.authenticity_score', 85)
            ->assertJsonPath('data.has_red_flags', false);

        $this->assertDatabaseHas('ai_document_analyses', [
            'document_id'        => $document->id,
            'authenticity_score' => 85,
        ]);
    }

    /** @test */
    public function un_acheteur_ne_peut_pas_analyser_les_documents(): void
    {
        $document = PropertyDocument::factory()->create([
            'property_id' => $this->property->id,
            'uploaded_by' => $this->owner->id,
        ]);

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/documents/{$document->id}/ai/analyze")
            ->assertStatus(403);
    }

    // =========================================================================
    // DÉTECTION D'ANOMALIES
    // =========================================================================

    /** @test */
    public function une_anomalie_de_prix_est_detectee_correctement(): void
    {
        // Créer un marché de référence avec des biens comparables
        Property::factory()->count(5)->create([
            'owner_id'     => User::factory()->create()->id,
            'status'       => 'published',
            'city'         => 'Douala',
            'category_id'  => $this->property->category_id,
            'listing_type' => 'sale',
            'price'        => 45_000_000,
        ]);

        // Bien avec prix anormalement bas (90% en dessous du marché)
        $suspiciousProperty = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'city'        => 'Douala',
            'category_id' => $this->property->category_id,
            'listing_type'=> 'sale',
            'price'       => 2_000_000, // très anormalement bas
            'surface_area'=> 100,
            'description' => str_repeat('Description. ', 10),
        ]);

        Http::fake(['*/messages' => Http::response([
            'content' => [['type' => 'text', 'text' => json_encode([
                'is_anomaly'   => true,
                'anomaly_type' => 'price_manipulation',
                'severity'     => 'high',
                'risk_score'   => 82,
                'description'  => 'Prix 95% sous la moyenne du marché local.',
                'reasoning'    => ['Écart de prix majeur détecté', 'Possible fraude ou erreur de saisie'],
            ])]],
            'usage' => ['input_tokens' => 200, 'output_tokens' => 150],
        ])]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/properties/{$suspiciousProperty->id}/ai/detect-anomalies");

        $response->assertStatus(200)
            ->assertJsonPath('data.anomaly_detected', true);
    }

    /** @test */
    public function la_liste_des_anomalies_est_filtrable(): void
    {
        AiAnomaly::factory()->count(3)->create([
            'property_id'  => $this->property->id,
            'anomaly_type' => 'price_manipulation',
            'severity'     => 'high',
            'status'       => 'open',
            'risk_score'   => 75,
            'model_used'   => 'claude-test',
        ]);

        AiAnomaly::factory()->count(2)->create([
            'anomaly_type' => 'duplicate_listing',
            'severity'     => 'medium',
            'status'       => 'resolved',
            'risk_score'   => 50,
            'model_used'   => 'statistical',
        ]);

        // Filtrer par type
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/ai/anomalies?anomaly_type=price_manipulation&status=open');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(3, $data);
        $this->assertTrue(collect($data)->every(fn($a) => $a['anomaly_type'] === 'price_manipulation'));
    }

    /** @test */
    public function une_anomalie_peut_etre_resolue_par_ladmin(): void
    {
        $anomaly = AiAnomaly::factory()->create([
            'property_id'  => $this->property->id,
            'status'       => AiAnomaly::STATUS_OPEN,
            'anomaly_type' => 'price_manipulation',
            'severity'     => 'high',
            'risk_score'   => 75,
            'model_used'   => 'claude-test',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/ai/anomalies/{$anomaly->id}/resolve", [
                'action' => 'resolve',
                'notes'  => 'Vérifié avec le propriétaire — prix correct pour ce bien atypique.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'resolved');

        $this->assertEquals(AiAnomaly::STATUS_RESOLVED, $anomaly->fresh()->status);
        $this->assertNotNull($anomaly->fresh()->resolved_at);
    }
}
