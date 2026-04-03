<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables des réservations et visites.
 * Gère le blocage 72h, le planning des visites,
 * les disponibilités propriétaire et la synchronisation calendrier.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Réservations ─────────────────────────────────────────────────
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('buyer_id');             // acheteur/locataire
            $table->uuid('cancelled_by')->nullable(); // qui a annulé

            $table->enum('status', [
                'active',    // réservation en cours (bien bloqué)
                'expired',   // 72h dépassées sans paiement
                'cancelled', // annulée manuellement
                'completed', // paiement effectué → transition sold/rented
            ])->default('active');

            // --- Fenêtre de réservation ---
            $table->timestamp('reserved_at');
            $table->timestamp('expires_at');       // reserved_at + 72h
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            // --- Conditions financières ---
            $table->decimal('property_price', 15, 2); // prix au moment de la réservation (snapshot)
            $table->decimal('deposit_amount', 15, 2)->default(0); // acompte versé
            $table->string('currency', 3)->default('XAF');

            // --- Conditions contractuelles ---
            $table->text('buyer_conditions')->nullable();   // conditions spéciales de l'acheteur
            $table->text('owner_conditions')->nullable();   // contre-conditions du propriétaire
            $table->boolean('conditions_agreed')->default(false);

            // --- Méta ---
            $table->string('reference')->unique(); // REF-YYYYMMDD-XXXX
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('buyer_id')->references('id')->on('users');
            $table->foreign('cancelled_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['property_id', 'status']);
            $table->index(['buyer_id', 'status']);
            $table->index('expires_at'); // pour le job d'expiration
        });

        // ── Disponibilités du propriétaire ────────────────────────────────
        Schema::create('owner_availabilities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('owner_id');
            $table->uuid('property_id')->nullable(); // null = disponibilité globale

            // Plage récurrente hebdomadaire
            $table->tinyInteger('day_of_week')->nullable(); // 0=dim, 1=lun … 6=sam
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_recurring')->default(true);

            // Ou créneau ponctuel
            $table->date('specific_date')->nullable();
            $table->boolean('is_blocked')->default(false); // exception (congé, indispo)

            $table->string('timezone')->default('Africa/Douala');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->foreign('owner_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['owner_id', 'day_of_week']);
            $table->index(['owner_id', 'specific_date']);
        });

        // ── Visites planifiées ────────────────────────────────────────────
        Schema::create('property_visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('visitor_id');            // acheteur/locataire
            $table->uuid('reservation_id')->nullable(); // liée à une réservation active
            $table->uuid('confirmed_by')->nullable(); // propriétaire ou agent ayant confirmé

            $table->enum('status', [
                'pending',    // demande envoyée, en attente de confirmation
                'confirmed',  // confirmée par le propriétaire
                'rescheduled',// reportée (nouveau créneau proposé)
                'cancelled',  // annulée
                'completed',  // visite effectuée
                'no_show',    // visiteur absent
            ])->default('pending');

            // --- Créneau horaire ---
            $table->timestamp('scheduled_at');          // créneau demandé
            $table->timestamp('confirmed_at_time')->nullable(); // créneau confirmé (peut différer)
            $table->integer('duration_minutes')->default(60);

            // --- Localisation ---
            $table->string('meeting_point')->nullable(); // lieu de rendez-vous précis
            $table->string('access_instructions')->nullable(); // code de porte, digicode, etc.

            // --- Feedback post-visite ---
            $table->integer('visitor_rating')->nullable();   // 1-5
            $table->text('visitor_feedback')->nullable();
            $table->timestamp('feedback_given_at')->nullable();

            // --- Google Calendar ---
            $table->string('google_event_id_visitor')->nullable();
            $table->string('google_event_id_owner')->nullable();
            $table->boolean('calendar_synced')->default(false);

            // --- Rappels ---
            $table->boolean('reminder_24h_sent')->default(false);
            $table->boolean('reminder_1h_sent')->default(false);

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('visitor_id')->references('id')->on('users');
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('set null');
            $table->foreign('confirmed_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['property_id', 'scheduled_at']);
            $table->index(['visitor_id', 'status']);
            $table->index('scheduled_at'); // pour les rappels
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_visits');
        Schema::dropIfExists('owner_availabilities');
        Schema::dropIfExists('reservations');
    }
};
