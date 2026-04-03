<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables de gestion documentaire.
 * Couvre documents, versions, types requis et journal des consultations.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Catalogue des types de documents ─────────────────────────────
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();           // ex: titre_foncier, cni, compromis
            $table->string('label');                    // ex: "Titre foncier"
            $table->text('description')->nullable();
            $table->enum('listing_type', ['sale', 'rent', 'both'])->default('both');
            $table->boolean('is_required')->default(true);   // obligatoire ou optionnel
            $table->integer('sort_order')->default(0);
            $table->json('allowed_mime_types')->nullable();   // ex: ["application/pdf","image/jpeg"]
            $table->unsignedBigInteger('max_size_bytes')->default(10485760); // 10 Mo par défaut
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ── Documents soumis par les propriétaires ────────────────────────
        Schema::create('property_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->foreignId('document_type_id')->constrained('document_types');
            $table->uuid('uploaded_by');               // propriétaire ou admin

            // --- Stockage S3 ---
            $table->string('disk')->default('s3');
            $table->string('path');                    // chemin S3 chiffré
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum_sha256');         // intégrité du fichier
            $table->boolean('is_encrypted')->default(true);

            // --- Watermark ---
            $table->string('watermarked_path')->nullable();  // version watermarkée
            $table->boolean('has_watermark')->default(false);

            // --- Statut de validation ---
            $table->enum('status', [
                'pending',   // uploadé, en attente de révision
                'approved',  // validé par le conseiller
                'rejected',  // rejeté
                'expired',   // document périmé (ex: identité expirée)
            ])->default('pending');

            $table->text('rejection_reason')->nullable();
            $table->uuid('reviewed_by')->nullable();   // conseiller juridique
            $table->timestamp('reviewed_at')->nullable();

            // --- Versioning ---
            $table->integer('version')->default(1);
            $table->uuid('previous_version_id')->nullable(); // lien version précédente

            // --- Métadonnées ---
            $table->date('document_date')->nullable();       // date du document
            $table->date('expiry_date')->nullable();         // date d'expiration
            $table->json('metadata')->nullable();            // données supplémentaires extraites
            $table->text('notes')->nullable();               // notes internes

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users');
            $table->foreign('reviewed_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['property_id', 'document_type_id']);
            $table->index(['property_id', 'status']);
        });

        // ── Journal de consultations (audit trail) ────────────────────────
        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('document_id');
            $table->uuid('accessed_by');               // utilisateur ayant consulté
            $table->enum('action', [
                'view',        // consultation
                'download',    // téléchargement
                'watermarked_view', // vue version watermarkée
            ]);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('purpose')->nullable();     // ex: 'legal_review', 'buyer_due_diligence'
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('property_documents')->onDelete('cascade');
            $table->foreign('accessed_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['document_id', 'created_at']);
            $table->index(['accessed_by', 'created_at']);
        });

        // ── Analyse de complétude du dossier ─────────────────────────────
        Schema::create('property_compliance_scores', function (Blueprint $table) {
            $table->id();
            $table->uuid('property_id')->unique();
            $table->integer('score')->default(0);          // score sur 100
            $table->integer('required_count')->default(0); // docs obligatoires attendus
            $table->integer('submitted_count')->default(0);// docs soumis
            $table->integer('approved_count')->default(0); // docs approuvés
            $table->json('missing_documents')->nullable();  // liste des codes manquants
            $table->json('expired_documents')->nullable();  // liste des docs expirés
            $table->boolean('is_complete')->default(false); // dossier complet ?
            $table->timestamp('last_analyzed_at')->nullable();
            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_compliance_scores');
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('document_types');
    }
};
