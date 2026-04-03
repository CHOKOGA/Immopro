<?php

namespace Tests\Feature\Document;

use App\Models\DocumentType;
use App\Models\Property;
use App\Models\PropertyDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Documents & Conformité.
 *
 * Lance avec : php artisan test --filter=DocumentTest
 */
class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $legal;
    private User     $admin;
    private User     $buyer;
    private Property $property;
    private DocumentType $docType;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');

        foreach (['admin', 'owner', 'buyer', 'legal', 'agency'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->legal = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');
        $this->buyer = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'draft',
            'listing_type' => 'sale',
        ]);

        $this->docType = DocumentType::create([
            'code'               => 'titre_foncier',
            'label'              => 'Titre foncier',
            'listing_type'       => 'sale',
            'is_required'        => true,
            'allowed_mime_types' => ['application/pdf', 'image/jpeg'],
            'max_size_bytes'     => 10485760,
        ]);
    }

    // =========================================================================
    // UPLOAD
    // =========================================================================

    /** @test */
    public function le_proprietaire_peut_uploader_un_document(): void
    {
        $file = UploadedFile::fake()->create('titre_foncier.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/documents", [
                'file'             => $file,
                'document_type_id' => $this->docType->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.version', 1);

        $this->assertDatabaseHas('property_documents', [
            'property_id'      => $this->property->id,
            'document_type_id' => $this->docType->id,
            'status'           => 'pending',
            'is_encrypted'     => true,
        ]);
    }

    /** @test */
    public function lacheteur_ne_peut_pas_uploader_un_document(): void
    {
        $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/documents", [
                'file'             => $file,
                'document_type_id' => $this->docType->id,
            ])
            ->assertStatus(422); // violation règle métier
    }

    /** @test */
    public function le_mime_type_invalide_est_rejete(): void
    {
        // Excel n'est pas dans les types autorisés pour titre_foncier
        $file = UploadedFile::fake()->create('doc.xlsx', 100, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/documents", [
                'file'             => $file,
                'document_type_id' => $this->docType->id,
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['file' => ["Format non accepté pour 'Titre foncier'. Formats valides : application/pdf, image/jpeg"]]);
    }

    /** @test */
    public function le_versioning_incremente_correctement(): void
    {
        // Upload v1
        $file1 = UploadedFile::fake()->create('v1.pdf', 100, 'application/pdf');
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/documents", [
                'file' => $file1, 'document_type_id' => $this->docType->id,
            ]);

        // Upload v2 (même type)
        $file2 = UploadedFile::fake()->create('v2.pdf', 100, 'application/pdf');
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/documents", [
                'file' => $file2, 'document_type_id' => $this->docType->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.version', 2);

        // Vérifier le lien vers la version précédente
        $v2 = PropertyDocument::where('property_id', $this->property->id)
            ->where('version', 2)->first();
        $this->assertNotNull($v2->previous_version_id);
    }

    // =========================================================================
    // CONTRÔLE D'ACCÈS
    // =========================================================================

    /** @test */
    public function le_conseiller_peut_obtenir_lurl_signee(): void
    {
        $document = PropertyDocument::factory()->create([
            'property_id'      => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by'      => $this->owner->id,
            'disk'             => 's3',
            'path'             => 'test/doc.pdf',
            'status'           => 'pending',
        ]);

        Storage::disk('s3')->put('test/doc.pdf', 'contenu simulé');

        $this->actingAs($this->legal, 'sanctum')
            ->getJson("/api/v1/documents/{$document->id}/url")
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['url', 'expires_at', 'action']]);
    }

    /** @test */
    public function lacheteur_ne_peut_voir_que_les_docs_approuves(): void
    {
        // Document pending → invisible pour l'acheteur
        $pendingDoc = PropertyDocument::factory()->create([
            'property_id' => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by' => $this->owner->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->getJson("/api/v1/properties/{$this->property->id}/documents");

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));
    }

    /** @test */
    public function lacheteur_ne_peut_pas_acceder_aux_docs_en_attente(): void
    {
        $document = PropertyDocument::factory()->create([
            'property_id' => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by' => $this->owner->id,
            'status' => 'pending', // pas encore approuvé
        ]);

        Storage::disk('s3')->put($document->path, 'test');

        // L'acheteur tente d'accéder → 403
        $this->actingAs($this->buyer, 'sanctum')
            ->getJson("/api/v1/documents/{$document->id}/url")
            ->assertStatus(403);
    }

    // =========================================================================
    // APPROBATION & REJET
    // =========================================================================

    /** @test */
    public function le_conseiller_juridique_peut_approuver_un_document(): void
    {
        $document = PropertyDocument::factory()->create([
            'property_id'      => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by'      => $this->owner->id,
            'status'           => 'pending',
        ]);

        $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/documents/{$document->id}/approve", [
                'notes' => 'Document conforme et lisible.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');

        $this->assertNotNull($document->fresh()->reviewed_at);
        $this->assertEquals($this->legal->id, $document->fresh()->reviewed_by);
    }

    /** @test */
    public function le_rejet_sans_motif_est_impossible(): void
    {
        $document = PropertyDocument::factory()->create([
            'property_id' => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by' => $this->owner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/documents/{$document->id}/reject", [
                'reason' => '', // vide → doit échouer
            ])
            ->assertStatus(422);
    }

    /** @test */
    public function un_acheteur_ne_peut_pas_approuver_un_document(): void
    {
        $document = PropertyDocument::factory()->create([
            'property_id' => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by' => $this->owner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/documents/{$document->id}/approve")
            ->assertStatus(403);
    }

    // =========================================================================
    // CONFORMITÉ
    // =========================================================================

    /** @test */
    public function le_score_de_conformite_est_calcule_correctement(): void
    {
        // Aucun document → score 0
        $response = $this->actingAs($this->legal, 'sanctum')
            ->getJson("/api/v1/properties/{$this->property->id}/documents/compliance");

        $response->assertStatus(200);
        $this->assertEquals(0, $response->json('data.score'));

        // Uploader et approuver le document requis
        $document = PropertyDocument::factory()->create([
            'property_id' => $this->property->id,
            'document_type_id' => $this->docType->id,
            'uploaded_by' => $this->owner->id,
            'status' => 'approved',
        ]);

        // Forcer le recalcul
        app(\App\Services\Document\ComplianceService::class)->recalculate($this->property);

        $response2 = $this->actingAs($this->legal, 'sanctum')
            ->getJson("/api/v1/properties/{$this->property->id}/documents/compliance");

        $this->assertEquals(100, $response2->json('data.score'));
        $this->assertTrue($response2->json('data.is_complete'));
    }

    /** @test */
    public function les_types_requis_indiquent_le_statut_de_soumission(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/v1/properties/{$this->property->id}/documents/types");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'required' => [['id', 'code', 'label', 'is_required', 'submitted', 'status']],
                    'optional',
                ],
            ]);

        // Le titre foncier doit apparaître comme non soumis
        $required = $response->json('data.required');
        $titreFoncier = collect($required)->firstWhere('code', 'titre_foncier');
        $this->assertFalse($titreFoncier['submitted']);
    }
}
