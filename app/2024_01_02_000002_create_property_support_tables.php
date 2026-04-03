<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables de support : médias, favoris, vues.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Médias d'un bien (photos, vidéos, plans) ──────────────────────
        Schema::create('property_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');

            $table->enum('type', ['photo', 'video', 'floor_plan', 'document']);
            $table->string('disk')->default('s3');         // disque de stockage
            $table->string('path');                        // chemin S3
            $table->string('url');                         // URL publique ou signée
            $table->string('thumbnail_url')->nullable();   // miniature générée
            $table->string('watermarked_url')->nullable(); // version avec watermark
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->integer('width')->nullable();          // dimensions image
            $table->integer('height')->nullable();
            $table->integer('duration_seconds')->nullable(); // durée vidéo
            $table->string('alt_text')->nullable();         // accessibilité & SEO
            $table->integer('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);   // image principale
            $table->boolean('is_watermarked')->default(false);
            $table->json('exif_data')->nullable();          // métadonnées EXIF

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->index(['property_id', 'type', 'sort_order']);
        });

        // ── Favoris ───────────────────────────────────────────────────────
        Schema::create('property_favorites', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->uuid('property_id');
            $table->timestamps();

            $table->unique(['user_id', 'property_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
        });

        // ── Vues (analytics) ──────────────────────────────────────────────
        Schema::create('property_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('property_id');
            $table->uuid('user_id')->nullable();    // null si visiteur anonyme
            $table->string('session_id', 100);       // pour déduplication
            $table->string('ip_address', 45)->nullable();
            $table->string('source')->nullable();    // ex: search, featured, direct
            $table->string('utm_source')->nullable();
            $table->timestamp('viewed_at');

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->index(['property_id', 'viewed_at']);
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_views');
        Schema::dropIfExists('property_favorites');
        Schema::dropIfExists('property_media');
    }
};
