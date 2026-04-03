<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables d'analytics pré-agrégées.
 * Les snapshots journaliers évitent de requêter toutes les tables à chaque
 * affichage de dashboard — crucial pour les rapports admin multi-dimensions.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Snapshots journaliers des métriques globales (admin) ──────────
        Schema::create('analytics_daily_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('snapshot_date')->unique();

            // Revenus
            $table->decimal('revenue_total', 15, 2)->default(0);
            $table->decimal('revenue_commissions', 12, 2)->default(0);
            $table->decimal('revenue_mtn_momo', 12, 2)->default(0);
            $table->decimal('revenue_orange_money', 12, 2)->default(0);
            $table->decimal('revenue_bank_transfer', 12, 2)->default(0);
            $table->string('currency', 3)->default('XAF');

            // Biens
            $table->integer('properties_submitted')->default(0);   // soumis à validation
            $table->integer('properties_published')->default(0);   // publiés
            $table->integer('properties_reserved')->default(0);    // réservés
            $table->integer('properties_sold')->default(0);        // vendus
            $table->integer('properties_rented')->default(0);      // loués

            // Utilisateurs
            $table->integer('new_users')->default(0);
            $table->integer('new_owners')->default(0);
            $table->integer('new_buyers')->default(0);

            // Workflow juridique
            $table->integer('reviews_submitted')->default(0);
            $table->integer('reviews_approved')->default(0);
            $table->integer('reviews_rejected')->default(0);
            $table->integer('reviews_sla_breached')->default(0);
            $table->decimal('avg_review_hours', 6, 2)->nullable();

            // Engagement
            $table->integer('total_views')->default(0);
            $table->integer('total_visits_planned')->default(0);
            $table->integer('total_reservations')->default(0);
            $table->decimal('conversion_rate', 5, 4)->nullable(); // vues → réservations

            $table->timestamps();
            $table->index('snapshot_date');
        });

        // ── Snapshots propriétaire (agrégés par bien) ─────────────────────
        Schema::create('analytics_property_snapshots', function (Blueprint $table) {
            $table->id();
            $table->uuid('property_id');
            $table->uuid('owner_id');
            $table->date('snapshot_date');

            $table->integer('views_count')->default(0);
            $table->integer('unique_visitors')->default(0);
            $table->integer('favorites_added')->default(0);
            $table->integer('visits_requested')->default(0);
            $table->integer('reservations_count')->default(0);

            $table->timestamps();

            $table->unique(['property_id', 'snapshot_date']);
            $table->index(['owner_id', 'snapshot_date']);
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
        });

        // ── Événements d'activité temps réel (SSE / admin feed) ──────────
        Schema::create('activity_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');         // property.published, payment.completed, etc.
            $table->uuid('actor_id')->nullable();  // utilisateur à l'origine
            $table->uuid('subject_id')->nullable();// entité concernée (property, user, etc.)
            $table->string('subject_type')->nullable();
            $table->json('payload')->nullable();   // données contextuelles
            $table->string('severity')->default('info'); // info, warning, success, error
            $table->timestamps();

            $table->index(['event_type', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_events');
        Schema::dropIfExists('analytics_property_snapshots');
        Schema::dropIfExists('analytics_daily_snapshots');
    }
};
