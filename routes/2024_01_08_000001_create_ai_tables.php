<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables du module IA.
 * Stocke les estimations de prix, recommandations personnalisées,
 * anomalies détectées et résultats d'analyse documentaire.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Estimations de prix IA ────────────────────────────────────────
        Schema::create('ai_price_estimates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('requested_by');          // propriétaire ou admin

            // Résultat de l'estimation
            $table->decimal('estimated_price', 15, 2);
            $table->decimal('price_low', 15, 2);    // borne basse de la fourchette
            $table->decimal('price_high', 15, 2);   // borne haute
            $table->string('currency', 3)->default('XAF');
            $table->integer('confidence_score');    // 0-100
            $table->enum('confidence_level', ['low', 'medium', 'high', 'very_high']);

            // Facteurs explicatifs
            $table->json('comparable_properties'); // biens similaires utilisés pour l'estimation
            $table->json('market_factors');        // facteurs de marché analysés
            $table->text('reasoning');             // explication textuelle de l'IA
            $table->json('price_trend');           // tendance prix sur 6 mois dans la zone

            // Contexte de la requête
            $table->integer('comparable_count');   // nombre de biens comparables trouvés
            $table->string('model_used');          // modèle Claude utilisé
            $table->integer('tokens_used')->nullable();

            // Validité
            $table->timestamp('valid_until');      // expire après 30 jours
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('requested_by')->references('id')->on('users');
            $table->index(['property_id', 'is_active']);
            $table->index('valid_until');
        });

        // ── Recommandations personnalisées ────────────────────────────────
        Schema::create('ai_recommendations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');               // acheteur/locataire cible
            $table->uuid('property_id');           // bien recommandé

            $table->decimal('relevance_score', 5, 2); // 0.00-100.00
            $table->json('match_reasons');            // raisons de la recommandation
            $table->json('user_profile_snapshot');    // snapshot du profil utilisateur utilisé

            $table->enum('recommendation_type', [
                'similar_viewed',   // similaire à ce que l'utilisateur a vu
                'price_match',      // dans la fourchette de prix de l'utilisateur
                'location_match',   // dans la zone géographique préférée
                'ai_curated',       // sélection IA pure
            ]);

            $table->boolean('was_clicked')->default(false);
            $table->boolean('led_to_reservation')->default(false);
            $table->timestamp('expires_at');         // recommandation périmée après 7 jours
            $table->timestamp('clicked_at')->nullable();

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');

            $table->unique(['user_id', 'property_id']); // une reco par bien par utilisateur
            $table->index(['user_id', 'relevance_score']);
            $table->index('expires_at');
        });

        // ── Anomalies détectées ────────────────────────────────────────────
        Schema::create('ai_anomalies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id')->nullable();
            $table->uuid('user_id')->nullable();
            $table->uuid('document_id')->nullable(); // si anomalie documentaire

            $table->enum('anomaly_type', [
                'price_manipulation',  // prix anormalement sous/sur-évalué
                'document_forgery',    // document potentiellement falsifié
                'suspicious_activity', // comportement suspect (multi-comptes, etc.)
                'data_inconsistency',  // incohérence entre les données déclarées
                'duplicate_listing',   // annonce dupliquée détectée
            ]);

            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            $table->integer('risk_score');          // 0-100
            $table->text('description');            // description de l'anomalie
            $table->json('evidence');               // preuves/données ayant déclenché l'alerte
            $table->json('ai_reasoning');           // raisonnement de l'IA

            // Résolution
            $table->enum('status', ['open', 'investigating', 'resolved', 'false_positive'])->default('open');
            $table->uuid('resolved_by')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->string('model_used');
            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['status', 'severity']);
            $table->index(['anomaly_type', 'status']);
        });

        // ── Analyses documentaires IA ─────────────────────────────────────
        Schema::create('ai_document_analyses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('document_id');
            $table->uuid('property_id');

            // Résultat de l'analyse
            $table->boolean('is_authentic')->nullable();    // null = incertain
            $table->integer('authenticity_score');          // 0-100
            $table->json('extracted_data');                 // données extraites du document
            $table->json('red_flags');                      // signaux d'alerte détectés
            $table->json('missing_fields');                 // champs obligatoires absents
            $table->text('ai_summary');                     // résumé de l'analyse

            // Métadonnées
            $table->string('document_type_detected');       // type détecté par l'IA
            $table->boolean('matches_declared_type');       // cohérent avec le type déclaré
            $table->string('model_used');
            $table->integer('tokens_used')->nullable();

            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('property_documents')->onDelete('cascade');
            $table->index('property_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_document_analyses');
        Schema::dropIfExists('ai_anomalies');
        Schema::dropIfExists('ai_recommendations');
        Schema::dropIfExists('ai_price_estimates');
    }
};
