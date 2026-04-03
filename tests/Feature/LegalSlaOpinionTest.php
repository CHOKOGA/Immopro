<?php

namespace Tests\Feature\Legal;

use App\Models\LegalChecklistItem;
use App\Models\LegalReview;
use App\Models\LegalReviewOpinion;
use App\Models\Property;
use App\Models\User;
use App\Notifications\Legal\LegalDecisionNotification;
use App\Notifications\Legal\SlaBreachedNotification;
use App\Notifications\Legal\SlaWarningNotification;
use App\Services\Legal\LegalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests complémentaires : SLA, avis structuré, notifications.
 *
 * Lance avec : php artisan test --filter=LegalSlaOpinionTest
 */
class LegalSlaOpinionTest extends TestCase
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

        foreach (['admin', 'owner', 'buyer', 'legal'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->legal = User::factory()->create(['email_verified_at' => now(), 'phone_number' => '+237600000001']);
        $this->legal->assignRole('legal');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->property = Property::factory()->create([
            'owner_id' => $this->owner->id, 'status' => 'pending_review',
        ]);

        // Données de checklist pour les tests d'avis structuré
        LegalChecklistItem::create([
            'code' => 'doc_titre_foncier', 'label' => 'Titre foncier',
            'category' => 'documents', 'is_blocking' => true,
        ]);
        LegalChecklistItem::create([
            'code' => 'titre_chaine_prop', 'label' => 'Chaîne de propriété',
            'category' => 'titre', 'is_blocking' => true,
        ]);
    }

    // =========================================================================
    // SLA — SURVEILLANCE
    // =========================================================================

    /** @test */
    public function la_deadline_sla_est_a_24h_de_la_creation(): void
    {
        $review = LegalReview::create([
            'property_id'  => $this->property->id,
            'submitted_by' => $this->owner->id,
            'status'       => LegalReview::STATUS_QUEUED,
        ]);

        $this->assertEqualsWithDelta(
            now()->addHours(24)->timestamp,
            $review->sla_deadline->timestamp,
            60 // 60 secondes de tolérance
        );
    }

    /** @test */
    public function lalerte_sla_est_envoyee_a_t_plus_20h(): void
    {
        // Créer un dossier il y a 20h
        $review = LegalReview::factory()->create([
            'property_id'   => $this->property->id,
            'submitted_by'  => $this->owner->id,
            'assigned_to'   => $this->legal->id,
            'status'        => LegalReview::STATUS_IN_REVIEW,
            'sla_alert_sent'=> false,
            'created_at'    => now()->subHours(20),
            'sla_deadline'  => now()->addHours(4), // 4h restantes
        ]);

        app(LegalWorkflowService::class)->processSlaChecks();

        // Alerte envoyée au conseiller et à l'admin
        Notification::assertSentTo($this->legal, SlaWarningNotification::class);
        Notification::assertSentTo($this->admin, SlaWarningNotification::class);

        // Marqué comme envoyé
        $this->assertTrue($review->fresh()->sla_alert_sent);
    }

    /** @test */
    public function le_sla_depasse_declenche_lescalade(): void
    {
        $review = LegalReview::factory()->create([
            'property_id'  => $this->property->id,
            'submitted_by' => $this->owner->id,
            'assigned_to'  => $this->legal->id,
            'status'       => LegalReview::STATUS_IN_REVIEW,
            'sla_breached' => false,
            'created_at'   => now()->subHours(25), // SLA dépassé
            'sla_deadline' => now()->subHour(),
        ]);

        $stats = app(LegalWorkflowService::class)->processSlaChecks();

        $this->assertEquals(1, $stats['escalated']);
        $this->assertEquals(LegalReview::STATUS_ESCALATED, $review->fresh()->status);
        $this->assertTrue($review->fresh()->sla_breached);
        Notification::assertSentTo($this->admin, SlaBreachedNotification::class);
    }

    /** @test */
    public function un_dossier_complete_ne_declenche_pas_dalarme_sla(): void
    {
        LegalReview::factory()->create([
            'property_id'  => $this->property->id,
            'submitted_by' => $this->owner->id,
            'status'       => LegalReview::STATUS_COMPLETED, // déjà terminé
            'sla_breached' => false,
            'created_at'   => now()->subHours(30),
            'sla_deadline' => now()->subHours(6),
        ]);

        $stats = app(LegalWorkflowService::class)->processSlaChecks();

        $this->assertEquals(0, $stats['escalated']);
        Notification::assertNothingSent();
    }

    // =========================================================================
    // AVIS STRUCTURÉ
    // =========================================================================

    /** @test */
    public function le_conseiller_peut_soumettre_un_avis_dapprobation(): void
    {
        $review = LegalReview::factory()->create([
            'property_id'  => $this->property->id,
            'submitted_by' => $this->owner->id,
            'assigned_to'  => $this->legal->id,
            'status'       => LegalReview::STATUS_IN_REVIEW,
        ]);

        $response = $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict'           => 'approved',
                'summary'           => 'Dossier complet et conforme aux exigences légales en vigueur au Cameroun.',
                'public_comment'    => 'Félicitations, votre bien est maintenant en ligne.',
                'checklist_results' => [
                    ['item_code' => 'doc_titre_foncier', 'result' => 'pass'],
                    ['item_code' => 'titre_chaine_prop', 'result' => 'pass'],
                ],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.verdict', 'approved');

        $this->assertEquals(LegalReview::STATUS_COMPLETED, $review->fresh()->status);
        $this->assertEquals(LegalReview::DECISION_APPROVED, $review->fresh()->decision);

        // Le bien doit être publié
        $this->assertEquals('published', $this->property->fresh()->status);

        // Notification au propriétaire
        Notification::assertSentTo($this->owner, LegalDecisionNotification::class);
    }

    /** @test */
    public function lavis_de_correction_necessite_au_moins_une_correction(): void
    {
        $review = LegalReview::factory()->create([
            'property_id' => $this->property->id,
            'submitted_by'=> $this->owner->id,
            'assigned_to' => $this->legal->id,
            'status'      => LegalReview::STATUS_IN_REVIEW,
        ]);

        // Avis revision_required sans corrections → doit échouer
        $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict' => 'revision_required',
                'summary' => 'Des corrections sont nécessaires pour ce dossier incomplet.',
                'checklist_results' => [['item_code' => 'doc_titre_foncier', 'result' => 'fail']],
                // 'required_corrections' absent → doit échouer
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['required_corrections']);
    }

    /** @test */
    public function le_rejet_necessite_un_fondement_juridique(): void
    {
        $review = LegalReview::factory()->create([
            'property_id' => $this->property->id,
            'submitted_by'=> $this->owner->id,
            'assigned_to' => $this->legal->id,
            'status'      => LegalReview::STATUS_IN_REVIEW,
        ]);

        // Rejet sans rejection_grounds → doit échouer
        $this->actingAs($this->legal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict' => 'rejected',
                'summary' => 'Dossier frauduleux, titre foncier falsifié.',
                'checklist_results' => [['item_code' => 'doc_titre_foncier', 'result' => 'fail']],
                // 'rejection_grounds' absent → doit échouer
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rejection_grounds']);
    }

    /** @test */
    public function un_conseiller_non_assigne_ne_peut_pas_soumettre_davis(): void
    {
        // Créer un 2ème conseiller
        $otherLegal = User::factory()->create(['email_verified_at' => now()]);
        $otherLegal->assignRole('legal');

        $review = LegalReview::factory()->create([
            'property_id' => $this->property->id,
            'submitted_by'=> $this->owner->id,
            'assigned_to' => $this->legal->id, // assigné à $this->legal, pas à $otherLegal
            'status'      => LegalReview::STATUS_IN_REVIEW,
        ]);

        $this->actingAs($otherLegal, 'sanctum')
            ->postJson("/api/v1/legal/reviews/{$review->id}/opinion", [
                'verdict' => 'approved',
                'summary' => 'Tentative d\'usurpation de dossier.',
                'checklist_results' => [],
            ])
            ->assertStatus(422);
    }

    // =========================================================================
    // FILE DE VALIDATION & PRIORITÉS
    // =========================================================================

    /** @test */
    public function les_dossiers_urgents_apparaissent_en_premier(): void
    {
        $property2 = Property::factory()->create(['owner_id' => $this->owner->id, 'status' => 'pending_review']);

        LegalReview::factory()->create([
            'property_id'    => $this->property->id,
            'submitted_by'   => $this->owner->id,
            'status'         => LegalReview::STATUS_QUEUED,
            'priority'       => 'normal',
            'priority_score' => 10,
        ]);

        LegalReview::factory()->create([
            'property_id'    => $property2->id,
            'submitted_by'   => $this->owner->id,
            'status'         => LegalReview::STATUS_QUEUED,
            'priority'       => 'urgent',
            'priority_score' => 60,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/legal/queue');

        $response->assertStatus(200);
        $data = $response->json('data.data');

        // Le dossier urgent doit être en premier
        $this->assertEquals($property2->id, $data[0]['property']['id']);
    }

    /** @test */
    public function les_stats_de_la_file_sont_correctes(): void
    {
        LegalReview::factory()->count(3)->create([
            'submitted_by' => $this->owner->id,
            'status'       => LegalReview::STATUS_QUEUED,
            'property_id'  => $this->property->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/legal/queue/stats');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => [
                'queued', 'in_review', 'escalated',
                'completed_today', 'sla_at_risk', 'avg_duration_h',
            ]]);
    }
}
