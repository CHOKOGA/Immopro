<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables du workflow juridique.
 * File de validation, assignations, avis structurés, SLA et métriques.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── File de validation juridique ──────────────────────────────────
        Schema::create('legal_review_queue', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('assigned_to')->nullable();   // conseiller juridique assigné
            $table->uuid('assigned_by')->nullable();   // admin ayant fait l'assignation

            // --- SLA ---
            $table->timestamp('submitted_at');         // heure de soumission (départ SLA)
            $table->timestamp('sla_deadline');         // submitted_at + 24h
            $table->timestamp('alert_sent_at')->nullable();      // alerte 20h envoyée
            $table->timestamp('sla_breach_notified_at')->nullable(); // alerte dépassement envoyée
            $table->boolean('sla_breached')->default(false);     // SLA dépassé ?

            // --- Statut ---
            $table->enum('status', [
                'queued',       // en attente d'assignation
                'assigned',     // assigné à un conseiller
                'in_review',    // révision en cours
                'completed',    // avis rendu (approuvé / rejeté / correction)
                'reassigned',   // réassigné à un autre conseiller
            ])->default('queued');

            // --- Métriques ---
            $table->integer('review_round')->default(1);  // numéro de tour (après re-soumission)
            $table->timestamp('started_at')->nullable();   // début de la révision
            $table->timestamp('completed_at')->nullable(); // avis rendu
            $table->integer('duration_minutes')->nullable(); // durée effective de révision

            $table->text('internal_notes')->nullable(); // notes internes (non visibles propriétaire)

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');
            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['status', 'sla_deadline']);
            $table->index(['assigned_to', 'status']);
            $table->index('sla_breached');
        });

        // ── Avis juridique structuré ──────────────────────────────────────
        Schema::create('legal_opinions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('review_queue_id');
            $table->uuid('property_id');
            $table->uuid('reviewer_id');               // conseiller ayant rédigé l'avis

            $table->enum('verdict', [
                'approved',          // bien validé, peut être publié
                'rejected',          // rejeté définitivement
                'revision_required', // corrections demandées (re-soumission possible)
            ]);

            // --- Contenu de l'avis ---
            $table->text('summary');                   // résumé exécutif
            $table->json('document_reviews');          // [ {doc_type, status, comment} ]
            $table->json('legal_risks')->nullable();   // risques juridiques identifiés
            $table->json('required_corrections')->nullable(); // liste des corrections si verdict = revision
            $table->text('public_comment')->nullable();  // commentaire visible par le propriétaire
            $table->text('private_notes')->nullable();   // notes internes uniquement

            // --- Checklist de validation ---
            $table->json('checklist')->nullable();     // [ {item, checked, comment} ]
            $table->integer('confidence_score')->nullable(); // score de confiance 0-100

            $table->timestamp('issued_at');            // date d'émission de l'avis

            $table->timestamps();

            $table->foreign('review_queue_id')->references('id')->on('legal_review_queue')->onDelete('cascade');
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('reviewer_id')->references('id')->on('users');

            $table->index(['property_id', 'issued_at']);
        });

        // ── Métriques de performance des conseillers ──────────────────────
        Schema::create('reviewer_performance_metrics', function (Blueprint $table) {
            $table->id();
            $table->uuid('reviewer_id');
            $table->integer('year');
            $table->integer('month');

            // Compteurs
            $table->integer('total_reviews')->default(0);
            $table->integer('approved_count')->default(0);
            $table->integer('rejected_count')->default(0);
            $table->integer('revision_count')->default(0);
            $table->integer('sla_breached_count')->default(0);

            // Délais
            $table->decimal('avg_duration_hours', 5, 2)->default(0); // durée moyenne en heures
            $table->decimal('sla_compliance_rate', 5, 2)->default(0); // % de dossiers dans le SLA

            $table->unique(['reviewer_id', 'year', 'month']);
            $table->foreign('reviewer_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });

        // ── Notifications de workflow ─────────────────────────────────────
        Schema::create('workflow_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('recipient_id');
            $table->uuid('triggered_by')->nullable(); // null = système automatique

            $table->string('type');           // ex: sla_warning, review_completed, correction_required
            $table->string('channel');        // email, sms, in_app, push
            $table->json('payload');          // données de la notification
            $table->boolean('sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable(); // erreur d'envoi si applicable

            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('recipient_id')->references('id')->on('users')->onDelete('cascade');

            $table->index(['recipient_id', 'sent', 'created_at']);
            $table->index(['property_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_notifications');
        Schema::dropIfExists('reviewer_performance_metrics');
        Schema::dropIfExists('legal_opinions');
        Schema::dropIfExists('legal_review_queue');
    }
};
