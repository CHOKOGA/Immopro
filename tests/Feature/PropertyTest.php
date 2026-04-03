<?php

namespace Tests\Feature\Property;

use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Gestion des biens.
 *
 * Lance avec : php artisan test --filter=PropertyTest
 */
class PropertyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $legal;
    private User $admin;
    private User $buyer;
    private PropertyCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Rôles
        foreach (['admin', 'owner', 'buyer', 'legal', 'agency'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner    = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');

        $this->legal    = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');

        $this->admin    = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->buyer    = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');

        $this->category = PropertyCategory::create(['name' => 'Appartement', 'slug' => 'appartement']);
    }

    private function propertyData(array $override = []): array
    {
        return array_merge([
            'title'        => 'Bel appartement F3 à Bonapriso',
            'description'  => str_repeat('Description détaillée du bien immobilier. ', 5), // > 100 chars
            'listing_type' => 'sale',
            'category_id'  => $this->category->id,
            'price'        => 45000000,
            'currency'     => 'XAF',
            'address'      => 'Rue de la Joie, Bonapriso',
            'city'         => 'Douala',
            'district'     => 'Bonapriso',
            'country_code' => 'CM',
        ], $override);
    }

    // =========================================================================
    // CRUD
    // =========================================================================

    /** @test */
    public function un_proprietaire_peut_creer_un_bien_en_brouillon(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
                         ->postJson('/api/v1/properties', $this->propertyData());

        $response->assertStatus(201)
                 ->assertJsonPath('data.status', 'draft')
                 ->assertJsonStructure(['data' => ['id', 'slug', 'title', 'status', 'meta_title']]);

        $this->assertDatabaseHas('properties', [
            'owner_id'     => $this->owner->id,
            'status'       => 'draft',
            'listing_type' => 'sale',
        ]);
    }

    /** @test */
    public function le_slug_est_genere_automatiquement(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
                         ->postJson('/api/v1/properties', $this->propertyData(['title' => 'Villa luxe à Yaoundé']));

        $response->assertStatus(201);
        $data = $response->json('data');
        $this->assertEquals('villa-luxe-a-yaounde', $data['slug']);
    }

    /** @test */
    public function un_acheteur_ne_peut_pas_creer_un_bien(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
             ->postJson('/api/v1/properties', $this->propertyData())
             ->assertStatus(403);
    }

    /** @test */
    public function un_bien_publie_est_accessible_publiquement(): void
    {
        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'published',
            'slug'        => 'appartement-test',
        ]);

        $this->getJson("/api/v1/properties/appartement-test")
             ->assertStatus(200)
             ->assertJsonPath('data.slug', 'appartement-test');
    }

    /** @test */
    public function un_brouillon_nest_pas_accessible_publiquement(): void
    {
        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'draft',
            'slug'        => 'brouillon-test',
        ]);

        $this->getJson("/api/v1/properties/brouillon-test")->assertStatus(404);
    }

    // =========================================================================
    // WORKFLOW D'ÉTATS
    // =========================================================================

    /** @test */
    public function un_proprietaire_peut_soumettre_un_bien_a_la_validation(): void
    {
        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'draft',
            'description' => str_repeat('Desc ', 25), // > 100 chars
        ]);

        // Ajouter une photo simulée
        $property->media()->create([
            'type' => 'photo', 'disk' => 's3', 'path' => 'test.jpg',
            'url' => 'https://example.com/test.jpg',
            'original_filename' => 'test.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1000,
        ]);

        $this->actingAs($this->owner, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/submit")
             ->assertStatus(200)
             ->assertJsonPath('data.status', 'pending_review');

        $this->assertDatabaseHas('property_status_histories', [
            'property_id' => $property->id,
            'from_status' => 'draft',
            'to_status'   => 'pending_review',
        ]);
    }

    /** @test */
    public function un_conseiller_peut_approuver_et_publier_un_bien(): void
    {
        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'pending_review',
        ]);

        $this->actingAs($this->legal, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/approve", [
                 'comment' => 'Documents conformes, bien approuvé.',
             ])
             ->assertStatus(200);

        // Le bien doit être publié automatiquement après approbation
        $this->assertEquals('published', $property->fresh()->status);
        $this->assertNotNull($property->fresh()->published_at);
    }

    /** @test */
    public function un_conseiller_peut_demander_une_revision(): void
    {
        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'pending_review',
        ]);

        $this->actingAs($this->legal, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/request-revision", [
                 'comment' => 'Le titre de propriété est manquant. Merci de le fournir.',
             ])
             ->assertStatus(200);

        $this->assertEquals('revision', $property->fresh()->status);
    }

    /** @test */
    public function une_transition_non_autorisee_est_rejetee(): void
    {
        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'published',
        ]);

        // Tenter d'approuver un bien déjà publié → impossible
        $this->actingAs($this->legal, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/approve")
             ->assertStatus(422);
    }

    // =========================================================================
    // UPLOAD MÉDIAS
    // =========================================================================

    /** @test */
    public function un_proprietaire_peut_uploader_une_photo(): void
    {
        Storage::fake('s3');

        $property = Property::factory()->create([
            'owner_id'    => $this->owner->id,
            'category_id' => $this->category->id,
            'status'      => 'draft',
        ]);

        $file = UploadedFile::fake()->image('photo.jpg', 800, 600)->size(500); // 500 KB

        $this->actingAs($this->owner, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/media", [
                 'file' => $file,
             ])
             ->assertStatus(201)
             ->assertJsonStructure(['data' => ['id', 'type', 'url', 'thumbnail_url']]);

        $this->assertEquals(1, $property->fresh()->media_count);
    }

    // =========================================================================
    // RECHERCHE & FILTRES
    // =========================================================================

    /** @test */
    public function la_recherche_filtre_par_type_de_transaction(): void
    {
        Property::factory()->count(3)->create([
            'owner_id' => $this->owner->id, 'category_id' => $this->category->id,
            'status' => 'published', 'listing_type' => 'sale',
        ]);
        Property::factory()->count(2)->create([
            'owner_id' => $this->owner->id, 'category_id' => $this->category->id,
            'status' => 'published', 'listing_type' => 'rent',
        ]);

        $response = $this->getJson('/api/v1/properties?listing_type=sale');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(3, $data);
        $this->assertTrue(collect($data)->every(fn($p) => $p['listing_type'] === 'sale'));
    }

    /** @test */
    public function la_recherche_filtre_par_fourchette_de_prix(): void
    {
        Property::factory()->create(['owner_id' => $this->owner->id, 'category_id' => $this->category->id,
            'status' => 'published', 'price' => 20000000]);
        Property::factory()->create(['owner_id' => $this->owner->id, 'category_id' => $this->category->id,
            'status' => 'published', 'price' => 50000000]);
        Property::factory()->create(['owner_id' => $this->owner->id, 'category_id' => $this->category->id,
            'status' => 'published', 'price' => 80000000]);

        $response = $this->getJson('/api/v1/properties?price_min=30000000&price_max=60000000');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.data'));
    }

    // =========================================================================
    // FAVORIS
    // =========================================================================

    /** @test */
    public function un_utilisateur_peut_ajouter_et_retirer_un_favori(): void
    {
        $property = Property::factory()->create([
            'owner_id' => $this->owner->id, 'category_id' => $this->category->id, 'status' => 'published',
        ]);

        // Ajouter
        $this->actingAs($this->buyer, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/favorite")
             ->assertJsonPath('favorited', true);

        $this->assertEquals(1, $property->fresh()->favorites_count);

        // Retirer
        $this->actingAs($this->buyer, 'sanctum')
             ->postJson("/api/v1/properties/{$property->id}/favorite")
             ->assertJsonPath('favorited', false);

        $this->assertEquals(0, $property->fresh()->favorites_count);
    }
}
