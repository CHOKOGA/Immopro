<?php

namespace Tests\Feature\Legal;

use App\Models\LegalOpinion;
use App\Models\LegalReviewQueue;
use App\Models\Property;
use App\Models\PropertyComplianceScore;
use App\Models\User;
use App\Services\Legal\LegalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Workflow Juridique.
 *
 * Lance avec : php artisan test --filter=LegalWorkflowTest
 */
class LegalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $legal;
    private User     $admin;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        foreach (['admin', 'owner', 'buyer', 'legal', 'agency'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');

        $this->legal = User::factory()->create(['email_verified_at' => now()]);
        $this->legal->assignRole('legal');

        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'draft',
            'listing_type' => 'sale',
            'description'  => str_repeat('Description détaillée. ', 10),
        ]);

        // Simuler un score de conformité suffisant
        PropertyComplianceScore::create([
            'property_id'     => $this->property->id,
            'score'           => 80,
            'is_complete'     => false,
            'last_analyzed_at'=> now(),
        ]);
    }

    // =========================================================================
    // SOUMISSION
    // =========================================================================

    /** @test */
    public function un_proprietaire_peut_soumettre_un_dossier_a_la_validation(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/submit-review");

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['review_id', 'sla_deadline', 'review_round', 'status'],
            ]);

        $this->assertDatabaseHas('legal_review_queue', [
            'property_id' => $this->property->id,
            'review_round'=> 1,
        ]);

        // Le bien doit être passé en pending_review
        $this->assertEquals('pending_review', $this->property->fresh()->status);
    }

    /** @test */
    public function la_soumission_echoue_si_score_conformite_insuffisant(): void
    {
        // Forcer le score à 0
        PropertyComplianceScore::updateOrCreate(
            ['property_id' => $this->property->id],
            ['score' => 40, 'last_analyzed_at' => now()]
        );

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/submit-review")
            ->assertStatus(422)
            ->assertJsonPath('errors.compliance', 'Le dossier est incomplet (40%). Score minimum requis : 60%.');
    }

    /** @test */
    public function la_soumission_incremente_le_tour_de_revision(): void
    {
        // Premier tour
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/submit-review");

        // Simuler un retour en révision
        $this->property->update(['status' => 'revision']);

        // Deuxième tour
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/submit-review");

        $response->assertJsonPath('data.review_round', 2);
    }

    // =========================================================================
    // ASSIGNATION
    // =========================================================================

    /** @test */
    public function ladmin_peut_assigner_un_dossier_a_un_conseiller(): void
    {
        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'submitted_at' => now(),
            'sla_deadline' => now()->addHours(24),
            'status'       => 'queued',
            'review_round' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/assign", [
                'reviewer_id' => $this->legal->id,
            ]);

        $response->assertStatus(200);
        $this->assertEquals($this->legal->id, $review->fresh()->assigned_to);
        $this->assertEquals('assigned', $review->fresh()->status);
    }

    /** @test */
    public function on_ne_peut_pas_assigner_a_un_non_conseiller(): void
    {
        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'submitted_at' => now(),
            'sla_deadline' => now()->addHours(24),
            'status'       => 'queued',
            'review_round' => 1,
        ]);

        $buyer = User::factory()->create(['email_verified_at' => now()]);
        $buyer->assignRole('buyer');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/assign", [
                'reviewer_id' => $buyer->id,
            ])
            ->assertStatus(422);
    }

    // =========================================================================
    // AVIS JURIDIQUE
    // =========================================================================

    /** @test */
    public function le_conseiller_peut_emettre_un_avis_approbatif(): void
    {
        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'assigned_to'  => $this->legal->id,
            'submitted_at' => now()->subHours(5),
            'sla_deadline' => now()->addHours(19),
            'status'       => 'in_review',
            'review_round' => 1,
        ]);
        $this->property->update(['status' => 'pending_review']);

        $response = $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict'        => 'approved',
                'summary'        => 'Dossier complet. Tous les documents requis sont présents et valides. La chaîne de propriété est claire.',
                'public_comment' => 'Félicitations, votre bien est maintenant publié.',
                'confidence_score' => 95,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.verdict', 'approved');

        // Le bien doit être publié automatiquement
        $this->assertEquals('published', $this->property->fresh()->status);

        // La révision doit être marquée comme complétée
        $this->assertEquals('completed', $review->fresh()->status);

        // Notification envoyée au propriétaire
        Notification::assertSentTo($this->owner, \App\Notifications\Legal\OpinionApprovedNotification::class);
    }

    /** @test */
    public function le_conseiller_peut_demander_des_corrections(): void
    {
        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'assigned_to'  => $this->legal->id,
            'submitted_at' => now()->subHours(3),
            'sla_deadline' => now()->addHours(21),
            'status'       => 'in_review',
            'review_round' => 1,
        ]);
        $this->property->update(['status' => 'pending_review']);

        $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict' => 'revision_required',
                'summary' => 'Le dossier est presque complet mais manque de certains documents essentiels pour finaliser la validation.',
                'required_corrections' => [
                    ['description' => 'Le certificat de propriété est illisible, veuillez en fournir une copie claire.', 'priority' => 'high'],
                    ['description' => "L'état hypothécaire date de plus de 6 mois.", 'priority' => 'medium'],
                ],
            ])
            ->assertStatus(201);

        // Le bien doit passer en révision
        $this->assertEquals('revision', $this->property->fresh()->status);

        Notification::assertSentTo($this->owner, \App\Notifications\Legal\RevisionRequestedNotification::class);
    }

    /** @test */
    public function lavis_de_revision_sans_corrections_est_refuse(): void
    {
        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'assigned_to'  => $this->legal->id,
            'submitted_at' => now(),
            'sla_deadline' => now()->addHours(24),
            'status'       => 'in_review',
            'review_round' => 1,
        ]);

        $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict' => 'revision_required',
                'summary' => 'Des corrections sont nécessaires pour ce dossier avant toute publication.',
                // required_corrections manquant → doit échouer
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.required_corrections', 'Les corrections requises doivent être listées.');
    }

    /** @test */
    public function un_non_assigne_ne_peut_pas_emettre_un_avis(): void
    {
        $autreConseiller = User::factory()->create(['email_verified_at' => now()]);
        $autreConseiller->assignRole('legal');

        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'assigned_to'  => $this->legal->id, // assigné à legal, pas à autreConseiller
            'submitted_at' => now(),
            'sla_deadline' => now()->addHours(24),
            'status'       => 'in_review',
            'review_round' => 1,
        ]);

        $this->actingAs($autreConseiller, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict' => 'approved',
                'summary' => str_repeat('Résumé ', 10),
            ])
            ->assertStatus(422);
    }

    // =========================================================================
    // SURVEILLANCE SLA
    // =========================================================================

    /** @test */
    public function le_monitoring_sla_detecte_les_depassements(): void
    {
        // Créer un dossier avec SLA dépassé
        $review = LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'assigned_to'  => $this->legal->id,
            'submitted_at' => now()->subHours(25),
            'sla_deadline' => now()->subHours(1), // SLA dépassé depuis 1h
            'status'       => 'in_review',
            'sla_breached' => false,
            'review_round' => 1,
        ]);

        app(LegalWorkflowService::class)->monitorSla();

        // Le SLA doit être marqué comme dépassé
        $this->assertTrue($review->fresh()->sla_breached);

        // Alerte envoyée aux admins
        Notification::assertSentTo($this->admin, \App\Notifications\Legal\SlaBreachEscalationNotification::class);
    }

    /** @test */
    public function le_monitoring_envoie_lalerte_20h(): void
    {
        // Dossier avec 3h restantes, alerte non encore envoyée
        LegalReviewQueue::create([
            'property_id'     => $this->property->id,
            'assigned_to'     => $this->legal->id,
            'submitted_at'    => now()->subHours(21),
            'sla_deadline'    => now()->addHours(3),
            'status'          => 'in_review',
            'sla_breached'    => false,
            'alert_sent_at'   => null,
            'review_round'    => 1,
        ]);

        app(LegalWorkflowService::class)->monitorSla();

        Notification::assertSentTo($this->legal, \App\Notifications\Legal\SlaWarningNotification::class);
        Notification::assertSentTo($this->admin, \App\Notifications\Legal\SlaWarningNotification::class);
    }

    // =========================================================================
    // FILE D'ATTENTE
    // =========================================================================

    /** @test */
    public function ladmin_peut_voir_toute_la_file(): void
    {
        LegalReviewQueue::create([
            'property_id'  => $this->property->id,
            'submitted_at' => now(),
            'sla_deadline' => now()->addHours(24),
            'status'       => 'queued',
            'review_round' => 1,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/legal/queue')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['reviews', 'stats' => [
                'total_queued', 'total_in_review', 'total_urgent', 'total_breached',
            ]]]);
    }
}
