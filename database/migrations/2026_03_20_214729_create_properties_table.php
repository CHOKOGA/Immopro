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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->enum('listing_type', ['sale', 'rent']);
            $table->string('category'); // apartment, house, villa, studio, commercial, land
            $table->integer('surface_area');
            $table->integer('rooms');
            $table->integer('bedrooms');
            $table->integer('bathrooms');
            $table->integer('floor_number')->nullable();
            $table->integer('total_floors')->nullable();
            $table->string('address');
            $table->string('city');
            $table->string('district');
            $table->bigInteger('price');
            $table->json('amenities')->nullable();
            $table->text('features')->nullable();
            
            // Status workflow
            $table->enum('status', [
                'draft',                    // Brouillon
                'pending_validation',       // En attente de validation
                'validated',               // Validé par conseiller
                'published',               // Publié en ligne
                'reserved',                // Réservé
                'sold',                    // Vendu
                'rented',                  // Loué
                'archived'                 // Archivé
            ])->default('draft');
            
            $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
            $table->string('slug')->unique();
            $table->boolean('is_available')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->onDelete('set null');
            
            // Transaction info
            $table->timestamp('transaction_date')->nullable();
            $table->bigInteger('transaction_price')->nullable();
            
            // Statistics
            $table->integer('views_count')->default(0);
            $table->integer('favorites_count')->default(0);
            $table->integer('reservations_count')->default(0);
            
            $table->timestamps();
            
            // Indexes
            $table->index(['status', 'is_available']);
            $table->index(['city', 'district']);
            $table->index(['listing_type', 'price']);
            $table->index(['owner_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
