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
        Schema::create('legal_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->onDelete('cascade');
            $table->foreignId('legal_advisor_id')->constrained('users')->onDelete('cascade');
            
            // Review status
            $table->enum('status', [
                'pending',              // En cours de review
                'approved',              // Approuvé
                'rejected',              // Rejeté
                'needs_revision'        // Nécessite révision
            ])->default('pending');
            
            // Review content
            $table->text('review_notes')->nullable(); // Notes générales
            $table->json('checklist')->nullable(); // Checklist des points vérifiés
            $table->text('recommendation')->nullable(); // Recommandation
            
            // Issues found
            $table->json('issues_found')->nullable(); // Problèmes détectés
            $table->json('required_corrections')->nullable(); // Corrections requises
            
            // Decision
            $table->text('rejection_reason')->nullable(); // Motif de rejet
            $table->enum('final_decision', [
                'approve',              // Approuver pour publication
                'reject',               // Rejeter
                'request_revision'     // Demander révision
            ])->nullable();
            
            // Timestamps
            $table->timestamp('review_started_at')->nullable();
            $table->timestamp('review_completed_at')->nullable();
            $table->timestamp('admin_reviewed_at')->nullable();
            $table->foreignId('admin_reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['property_id', 'status']);
            $table->index(['legal_advisor_id', 'status']);
            $table->index(['status', 'final_decision']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_reviews');
    }
};
