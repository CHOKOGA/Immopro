<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('property_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->onDelete('cascade');
            $table->string('filename');
            $table->string('file_path'); // S3 path
            $table->string('file_type'); // pdf, jpg, png
            $table->bigInteger('file_size');
            
            // Document types
            $table->enum('document_type', [
                'title_deed',          // Titre foncier
                'id_card',             // Carte d'identité
                'cadastral_plan',      // Plan cadastral
                'building_permit',     // Permis de construire
                'tax_receipt',         // Reçu fiscal
                'other'                // Autre
            ]);
            
            // Status workflow
            $table->enum('status', [
                'uploaded',            // Uploadé par propriétaire
                'pending_review',      // En attente de review
                'approved',            // Approuvé par conseiller
                'rejected',            // Rejeté
                'expired'              // Expiré
            ])->default('uploaded');
            
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['property_id', 'document_type']);
            $table->index(['status', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_documents');
    }
};
