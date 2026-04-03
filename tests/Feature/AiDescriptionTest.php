<?php

namespace Tests\Feature\Ai;

use App\Models\AiGeneratedDescription;
use App\Models\AiUserInteraction;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use App\Services\Ai\ClaudeService;
use App\Services\Ai\DescriptionGeneratorService;
use App\Services\Ai\UserBehaviorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests complémentaires — ClaudeService, descriptions IA, tracking comportemental.
 *
 * Lance avec : php artisan test --filter=AiDescriptionTest
 */
class AiDescriptionTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $buyer;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'owner', 'buyer'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->buyer = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');

        $category = PropertyCategory::create(['name' => 'Appartement', 'slug' => 'appartement']);

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'published',
            'price'        => 25_000_000,
            'listing_type' => 'sale',
            'city'         => 'Douala',
            'category_id'  => $category->id,
            'description'  => str_repeat('Description existante. ', 10),
        ]);
    }

    // =========================================================================
    // CLAUDE SERVICE
    // =========================================================================

    /** @test */
    public function claude_service_extrait_le_json_des_reponses_avec_markdown(): void
    {
        $service = new ClaudeService();

        // Simuler une réponse avec backticks markdown
        $rawWithMarkdown = "```json\n{\"key\": \"value\", \"number\": 42}\n```";
        $reflection = new \ReflectionClass($service);
        $method     = $reflection->getMethod('extractJson');
        $method->setAccessible(true);

        $result = $method->invoke($service, $rawWithMarkdown);
        $decoded = json_decode($result, true);

        $this->assertEquals('value', $decoded['key']);
        $this->assertEquals(42, $decoded['number']);
    }

    /** @test */
    public function claude_service_retry_sur_erreur_429(): void
    {
        // Mock : deux erreurs 429 puis succès
        Http::fake([
            'api.anthropic.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Too many requests']], 429)
                ->push(['error' => ['message' => 'Too many requests']], 429)
                ->push(['content' => [['type' => 'text', 'text' => 'Réponse réussie']]], 200),
        ]);

        $service = new ClaudeService(apiKey: 'test-key');

        // On mock sleep pour ne pas attendre pendant les tests
        $result = $service->ask('Système', 'Message test', 100);
        $this->assertEquals('Réponse réussie', $result);
    }

    /** @test */
    public function claude_service_leve_une_exception_apres_3_echecs(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => ['message' => 'Internal Server Error']], 500),
        ]);

        $service = new ClaudeService(apiKey: 'test-key');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/temporairement indisponible/');

        $service->ask('Système', 'Message test', 100);
    }

    // =========================================================================
    // GÉNÉRATION DE DESCRIPTIONS
    // =========================================================================

    /** @test */
    public function le_proprietaire_peut_generer_une_description_ia(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => 'Magnifique appartement F3 entièrement rénové à Douala, idéalement situé dans le quartier résidentiel de Bonapriso. Lumineux et spacieux, il offre un cadre de vie moderne avec ses équipements haut de gamme.',
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/description", [
                'tone' => 'professional',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['data' => ['id', 'description_fr', 'tone', 'is_approved']]);

        $this->assertDatabaseHas('ai_generated_descriptions', [
            'property_id' => $this->property->id,
            'tone'        => 'professional',
            'is_approved' => false,
        ]);
    }

    /** @test */
    public function lacheteur_ne_peut_pas_generer_de_description(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/description")
            ->assertStatus(403);
    }

    /** @test */
    public function la_description_est_mise_en_cache_30_jours(): void
    {
        // Créer une description récente (1 jour)
        $existing = AiGeneratedDescription::create([
            'property_id'    => $this->property->id,
            'description_fr' => 'Description existante en cache.',
            'tone'           => 'professional',
            'model_used'     => 'claude-sonnet-4-6',
            'updated_at'     => now()->subDay(),
        ]);

        // Le service ne doit PAS rappeler l'API (description < 30 jours)
        Http::fake(); // aucun appel ne doit se produire

        $service = app(DescriptionGeneratorService::class);
        $result  = $service->generate($this->property, 'professional');

        $this->assertEquals($existing->id, $result->id);
        Http::assertNothingSent(); // zéro appel API
    }

    /** @test */
    public function le_proprietaire_peut_approuver_et_appliquer_une_description(): void
    {
        AiGeneratedDescription::create([
            'property_id'    => $this->property->id,
            'description_fr' => 'Description IA approuvée pour publication.',
            'tone'           => 'friendly',
            'model_used'     => 'claude-sonnet-4-6',
            'is_approved'    => false,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/ai/description/approve", [
                'apply_to_property' => true,
            ])
            ->assertStatus(200);

        $this->assertTrue(
            AiGeneratedDescription::where('property_id', $this->property->id)->first()->is_approved
        );

        // La description du bien doit être mise à jour
        $this->assertEquals(
            'Description IA approuvée pour publication.',
            $this->property->fresh()->description
        );
    }

    // =========================================================================
    // TRACKING COMPORTEMENTAL
    // =========================================================================

    /** @test */
    public function une_interaction_est_enregistree_avec_le_bon_poids(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson('/api/v1/ai/track-interaction', [
                'property_id' => $this->property->id,
                'type'        => 'favorite',
            ])
            ->assertStatus(204);

        // Note: le dispatch est asynchrone en prod, synchrone en test
        $this->assertDatabaseHas('ai_user_interactions', [
            'user_id'     => $this->buyer->id,
            'property_id' => $this->property->id,
            'type'        => 'favorite',
            'weight'      => 3.0,
        ]);
    }

    /** @test */
    public function les_vues_dupliquees_dans_la_meme_heure_sont_ignorees(): void
    {
        // Première vue
        AiUserInteraction::create([
            'user_id'     => $this->buyer->id,
            'property_id' => $this->property->id,
            'type'        => 'view',
            'weight'      => 0.5,
            'occurred_at' => now()->subMinutes(30),
        ]);

        $service = app(UserBehaviorService::class);
        $service->track($this->buyer, $this->property, 'view');

        // Toujours 1 seule vue (déduplication)
        $this->assertEquals(1, AiUserInteraction::where('user_id', $this->buyer->id)->count());
    }

    /** @test */
    public function le_profil_utilisateur_est_construit_correctement(): void
    {
        // Simuler des interactions variées
        $cities = ['Douala', 'Douala', 'Yaoundé'];
        $prices = [15_000_000, 20_000_000, 45_000_000];

        foreach (range(0, 2) as $i) {
            $prop = Property::factory()->create([
                'owner_id'     => $this->owner->id,
                'city'         => $cities[$i],
                'price'        => $prices[$i],
                'listing_type' => 'sale',
            ]);

            AiUserInteraction::create([
                'user_id'     => $this->buyer->id,
                'property_id' => $prop->id,
                'type'        => 'view',
                'weight'      => 0.5,
                'occurred_at' => now()->subDays($i),
            ]);
        }

        $service = app(UserBehaviorService::class);
        $profile = $service->buildUserProfile($this->buyer);

        $this->assertTrue($profile['has_history']);
        $this->assertContains('Douala', $profile['preferred_cities']); // ville la plus vue
        $this->assertEquals('sale', $profile['preferred_type']);
        $this->assertNotEmpty($profile['seen_property_ids']);
    }

    /** @test */
    public function le_profil_est_vide_sans_historique(): void
    {
        $service = app(UserBehaviorService::class);
        $profile = $service->buildUserProfile($this->buyer);

        $this->assertFalse($profile['has_history']);
    }
}
