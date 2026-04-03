<?php

namespace Tests\Feature\Reservation;

use App\Models\OwnerAvailability;
use App\Models\Property;
use App\Models\PropertyVisit;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Reservation\ReservationService;
use App\Services\Reservation\VisitService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Réservations & Visites.
 *
 * Lance avec : php artisan test --filter=ReservationVisitTest
 */
class ReservationVisitTest extends TestCase
{
    use RefreshDatabase;

    private User     $owner;
    private User     $buyer;
    private User     $buyer2;
    private User     $admin;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        foreach (['admin', 'owner', 'buyer', 'legal'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner  = User::factory()->create(['email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->buyer  = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');
        $this->buyer2 = User::factory()->create(['email_verified_at' => now()]);
        $this->buyer2->assignRole('buyer');
        $this->admin  = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->property = Property::factory()->create([
            'owner_id' => $this->owner->id,
            'status'   => Property::STATUS_PUBLISHED,
            'price'    => 45_000_000,
            'currency' => 'XAF',
        ]);
    }

    // =========================================================================
    // RÉSERVATIONS
    // =========================================================================

    /** @test */
    public function un_acheteur_peut_reserver_un_bien_publie(): void
    {
        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/reserve");

        $response->assertStatus(201)
            ->assertJsonStructure(['data' => [
                'id', 'reference', 'status', 'expires_at',
                'remaining_seconds', 'property_price',
            ]])
            ->assertJsonPath('data.status', 'active');

        // Le bien doit être passé en statut réservé
        $this->assertEquals(Property::STATUS_RESERVED, $this->property->fresh()->status);

        // La réservation doit expirer dans ~72h
        $reservation = Reservation::where('buyer_id', $this->buyer->id)->first();
        $this->assertEqualsWithDelta(
            now()->addHours(72)->timestamp,
            $reservation->expires_at->timestamp,
            60
        );
    }

    /** @test */
    public function un_bien_deja_reserve_ne_peut_pas_etre_reserve_a_nouveau(): void
    {
        // Première réservation
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/reserve");

        // Deuxième tentative par un autre acheteur
        $this->actingAs($this->buyer2, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/reserve")
            ->assertStatus(422);
    }

    /** @test */
    public function le_proprietaire_ne_peut_pas_reserver_son_propre_bien(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/reserve")
            ->assertStatus(422);
    }

    /** @test */
    public function une_reservation_peut_etre_annulee_par_lacheteur(): void
    {
        $reservation = Reservation::factory()->create([
            'property_id'  => $this->property->id,
            'buyer_id'     => $this->buyer->id,
            'status'       => 'active',
            'expires_at'   => now()->addHours(48),
            'property_price'=> $this->property->price,
        ]);
        $this->property->update(['status' => Property::STATUS_RESERVED]);

        $this->actingAs($this->buyer, 'sanctum')
            ->deleteJson("/api/v1/reservations/{$reservation->id}", [
                'reason' => 'Changement de projet.',
            ])
            ->assertStatus(200);

        // Le bien doit être republié
        $this->assertEquals(Property::STATUS_PUBLISHED, $this->property->fresh()->status);
        $this->assertEquals('cancelled', $reservation->fresh()->status);
    }

    /** @test */
    public function une_reservation_expiree_libere_le_bien_automatiquement(): void
    {
        $reservation = Reservation::factory()->create([
            'property_id'  => $this->property->id,
            'buyer_id'     => $this->buyer->id,
            'status'       => 'active',
            'reserved_at'  => now()->subHours(73),
            'expires_at'   => now()->subHour(), // expirée depuis 1h
            'property_price'=> $this->property->price,
        ]);
        $this->property->update(['status' => Property::STATUS_RESERVED]);

        $released = app(ReservationService::class)->releaseExpired();

        $this->assertEquals(1, $released);
        $this->assertEquals('expired', $reservation->fresh()->status);
        $this->assertEquals(Property::STATUS_PUBLISHED, $this->property->fresh()->status);
    }

    /** @test */
    public function un_acheteur_ne_peut_pas_avoir_plus_de_3_reservations_actives(): void
    {
        // Créer 3 propriétés et les réserver
        $properties = Property::factory()->count(3)->create([
            'owner_id' => $this->owner->id,
            'status'   => Property::STATUS_PUBLISHED,
        ]);

        foreach ($properties as $prop) {
            Reservation::factory()->create([
                'property_id'   => $prop->id,
                'buyer_id'      => $this->buyer->id,
                'status'        => 'active',
                'expires_at'    => now()->addHours(60),
                'property_price'=> $prop->price,
            ]);
        }

        // 4ème tentative → doit échouer
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/reserve")
            ->assertStatus(422)
            ->assertJsonFragment(['buyer' => ["Vous avez atteint le maximum de 3 réservations simultanées."]]);
    }

    /** @test */
    public function la_reference_de_reservation_est_unique_et_formatee(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/reserve");

        $reservation = Reservation::where('buyer_id', $this->buyer->id)->first();
        $this->assertMatchesRegularExpression('/^RES-\d{8}-[A-Z0-9]{4}$/', $reservation->reference);
    }

    // =========================================================================
    // VISITES
    // =========================================================================

    /** @test */
    public function un_acheteur_peut_demander_une_visite(): void
    {
        $scheduledAt = now()->addDays(2)->setHour(10)->setMinute(0)->setSecond(0);

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/visits", [
                'scheduled_at'     => $scheduledAt->toIso8601String(),
                'duration_minutes' => 60,
                'meeting_point'    => 'Entrée principale de l\'immeuble',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        Notification::assertSentTo($this->owner, \App\Notifications\Visit\VisitRequestedNotification::class);
    }

    /** @test */
    public function une_visite_ne_peut_pas_etre_planifiee_moins_de_2h_a_lavance(): void
    {
        $tooSoon = now()->addMinutes(90); // moins de 2h

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/visits", [
                'scheduled_at' => $tooSoon->toIso8601String(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['scheduled_at']);
    }

    /** @test */
    public function la_detection_de_conflits_bloque_les_chevauchements(): void
    {
        $slot = now()->addDays(2)->setHour(10)->setMinute(0);

        // Première visite
        PropertyVisit::factory()->create([
            'property_id'      => $this->property->id,
            'visitor_id'       => $this->buyer->id,
            'status'           => 'confirmed',
            'scheduled_at'     => $slot,
            'duration_minutes' => 60,
        ]);

        // Tentative chevauchante (30 min après = dans le buffer)
        $this->actingAs($this->buyer2, 'sanctum')
            ->postJson("/api/v1/properties/{$this->property->id}/visits", [
                'scheduled_at' => $slot->copy()->addMinutes(45)->toIso8601String(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['scheduled_at']);
    }

    /** @test */
    public function le_proprietaire_peut_confirmer_une_visite(): void
    {
        $visit = PropertyVisit::factory()->create([
            'property_id'  => $this->property->id,
            'visitor_id'   => $this->buyer->id,
            'status'       => 'pending',
            'scheduled_at' => now()->addDays(3),
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/visits/{$visit->id}/confirm", [
                'access_instructions' => 'Code d\'entrée : 4521',
            ])
            ->assertStatus(200);

        $this->assertEquals('confirmed', $visit->fresh()->status);
        $this->assertEquals('Code d\'entrée : 4521', $visit->fresh()->access_instructions);

        Notification::assertSentTo($this->buyer, \App\Notifications\Visit\VisitConfirmedNotification::class);
    }

    /** @test */
    public function les_rappels_de_visites_sont_envoyes_correctement(): void
    {
        // Visite dans ~24h
        PropertyVisit::factory()->create([
            'property_id'       => $this->property->id,
            'visitor_id'        => $this->buyer->id,
            'status'            => 'confirmed',
            'scheduled_at'      => now()->addHours(24),
            'reminder_24h_sent' => false,
        ]);

        // Visite dans ~1h
        PropertyVisit::factory()->create([
            'property_id'      => $this->property->id,
            'visitor_id'       => $this->buyer2->id,
            'status'           => 'confirmed',
            'scheduled_at'     => now()->addMinutes(60),
            'reminder_1h_sent' => false,
        ]);

        $stats = app(VisitService::class)->sendReminders();

        $this->assertEquals(1, $stats['sent_24h']);
        $this->assertEquals(1, $stats['sent_1h']);
    }

    /** @test */
    public function un_visiteur_peut_soumettre_un_feedback_apres_visite(): void
    {
        $visit = PropertyVisit::factory()->create([
            'property_id'  => $this->property->id,
            'visitor_id'   => $this->buyer->id,
            'status'       => 'confirmed',
            'scheduled_at' => now()->subHours(2), // déjà passée
        ]);

        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/visits/{$visit->id}/feedback", [
                'rating'   => 4,
                'feedback' => 'Très bel appartement, bien exposé et calme. Quelques finitions à prévoir.',
            ])
            ->assertStatus(200);

        $this->assertEquals(4, $visit->fresh()->visitor_rating);
        $this->assertEquals('completed', $visit->fresh()->status);
    }
}
