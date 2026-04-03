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
        // Create users table with enhanced features
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 255)->unique();
            $table->string('phone', 20)->unique()->nullable();
            $table->string('password_hash');
            $table->enum('role', ['client', 'owner', 'legal_advisor', 'admin', 'super_admin'])->default('client');
            $table->enum('kyc_status', ['pending', 'submitted', 'under_review', 'verified', 'rejected', 'suspended'])->default('pending');
            $table->timestamp('kyc_verified_at')->nullable();
            $table->text('kyc_rejection_reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->text('two_factor_secret')->nullable();
            $table->json('two_factor_backup_codes')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->integer('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->string('avatar_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('company_name', 255)->nullable();
            $table->string('company_registration', 100)->nullable();
            $table->string('tax_id', 50)->nullable();
            $table->string('preferred_language', 5)->default('fr');
            $table->string('timezone', 50)->default('Africa/Douala');
            $table->json('notification_preferences')->default('{}');
            $table->json('privacy_settings')->default('{}');
            $table->enum('subscription_tier', ['free', 'basic', 'premium', 'enterprise'])->default('free');
            $table->timestamp('subscription_expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('email');
            $table->index('role');
            $table->index('kyc_status');
            $table->index('is_active');
            $table->index('created_at');
        });

        // Create properties table
        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('owner_id');
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->text('description');
            $table->enum('property_type', ['apartment', 'house', 'studio', 'loft', 'villa', 'penthouse', 'townhouse', 'commercial', 'land', 'garage', 'other']);
            $table->enum('transaction_type', ['sale', 'rent', 'sale_rent']);
            $table->decimal('price', 15, 2);
            $table->string('currency', 3)->default('XAF');
            $table->decimal('price_per_sqm', 15, 2)->nullable();
            $table->text('address');
            $table->string('city', 100);
            $table->string('country_code', 2)->default('CM');
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->decimal('surface_area', 8, 2);
            $table->decimal('land_area', 8, 2)->nullable();
            $table->integer('bedrooms')->nullable();
            $table->integer('bathrooms')->nullable();
            $table->integer('parking_spaces')->nullable();
            $table->integer('year_built')->nullable();
            $table->integer('floor_number')->nullable();
            $table->integer('total_floors')->nullable();
            $table->string('energy_rating', 10)->nullable();
            $table->boolean('furnished')->default(false);
            $table->date('available_from')->nullable();
            $table->enum('status', ['draft', 'pending_review', 'under_analysis', 'legally_compliant', 'published', 'reserved', 'under_contract', 'sold', 'rented', 'archived'])->default('draft');
            $table->enum('legal_status', ['pending', 'under_review', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_fraudulent')->default(false);
            $table->text('fraud_reason')->nullable();
            $table->timestamp('fraud_reported_at')->nullable();
            $table->integer('views_count')->default(0);
            $table->integer('favorites_count')->default(0);
            $table->integer('inquiries_count')->default(0);
            $table->string('seo_title', 255)->nullable();
            $table->text('seo_description')->nullable();
            $table->json('meta_keywords')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign key
            $table->foreign('owner_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('owner_id');
            $table->index('status');
            $table->index('legal_status');
            $table->index('city');
            $table->index('price');
            $table->index('property_type');
            $table->index(['is_active', 'is_available']);
            $table->index(['latitude', 'longitude']);
            $table->index('created_at');
        });

        // Create legal_documents table
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('owner_id');
            $table->enum('document_type', ['title_deed', 'property_deed', 'id_card', 'passport', 'company_registration', 'tax_clearance', 'building_permit', 'insurance', 'other']);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('file_url');
            $table->string('file_hash', 64);
            $table->integer('file_size');
            $table->string('mime_type', 100);
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'expired', 'superseded'])->default('pending');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('legal_review_status', ['pending', 'in_review', 'approved', 'rejected', 'needs_more_info'])->default('pending');
            $table->uuid('legal_reviewer_id')->nullable();
            $table->text('legal_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('additional_requirements')->default('[]');
            $table->timestamp('additional_deadline')->nullable();
            $table->string('watermark_url')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->integer('version')->default(1);
            $table->uuid('parent_document_id')->nullable();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign keys
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('owner_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('legal_reviewer_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('parent_document_id')->references('id')->on('legal_documents')->onDelete('set null');
            
            // Indexes
            $table->index('property_id');
            $table->index('status');
            $table->index('document_type');
            $table->index('priority');
            $table->index('legal_reviewer_id');
        });

        // Create reservations table
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('user_id');
            $table->enum('status', ['active', 'accepted', 'rejected', 'cancelled', 'expired', 'completed'])->default('active');
            $table->decimal('reservation_fee', 10, 2);
            $table->string('currency', 3)->default('XAF');
            $table->enum('payment_status', ['pending', 'processing', 'completed', 'failed', 'cancelled', 'refunded'])->default('pending');
            $table->enum('payment_method', ['mtn_mobile_money', 'orange_money', 'bank_transfer', 'credit_card', 'crypto'])->nullable();
            $table->string('transaction_id', 255)->nullable();
            $table->timestamp('expires_at');
            $table->text('message')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('auto_cancelled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign keys
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('property_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('expires_at');
            
            // Unique constraint for active reservations
            $table->unique(['property_id', 'status'], 'reservations_unique_active');
        });

        // Create payments table
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('property_id')->nullable();
            $table->uuid('reservation_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('XAF');
            $table->enum('payment_type', ['reservation_fee', 'rent_payment', 'sale_payment', 'deposit', 'commission', 'service_fee']);
            $table->enum('payment_method', ['mtn_mobile_money', 'orange_money', 'bank_transfer', 'credit_card', 'crypto']);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled', 'refunded'])->default('pending');
            $table->string('transaction_id', 255)->unique();
            $table->string('external_transaction_id', 255)->nullable();
            $table->json('processor_response')->nullable();
            $table->string('receipt_url')->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->decimal('refunded_amount', 15, 2)->default(0);
            $table->text('refund_reason')->nullable();
            $table->decimal('commission_amount', 10, 2)->nullable();
            $table->decimal('commission_rate', 5, 4)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('set null');
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('set null');
            
            // Indexes
            $table->index('user_id');
            $table->index('status');
            $table->index('payment_type');
            $table->index('transaction_id');
        });

        // Create visits table
        Schema::create('visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reservation_id');
            $table->uuid('user_id');
            $table->uuid('owner_id');
            $table->date('visit_date');
            $table->time('visit_time');
            $table->integer('duration_minutes')->default(30);
            $table->enum('status', ['scheduled', 'confirmed', 'rejected', 'completed', 'cancelled', 'no_show'])->default('scheduled');
            $table->text('message')->nullable();
            $table->text('owner_message')->nullable();
            $table->date('proposed_date')->nullable();
            $table->time('proposed_time')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->integer('feedback_rating')->nullable()->check('feedback_rating >= 1 AND feedback_rating <= 5');
            $table->text('feedback_comment')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign keys
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('owner_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('reservation_id');
            $table->index('visit_date');
            $table->index('status');
        });

        // Create notifications table
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->enum('type', ['reservation_created', 'reservation_accepted', 'reservation_rejected', 'visit_scheduled', 'payment_received', 'contract_signed', 'document_approved', 'document_rejected', 'system_alert', 'marketing']);
            $table->string('title', 255);
            $table->text('content');
            $table->json('data')->default('{}');
            $table->json('channels')->default('["database"]');
            $table->enum('status', ['pending', 'sent', 'delivered', 'read', 'failed'])->default('pending');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            
            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('user_id');
            $table->index('status');
            $table->index('type');
        });

        // Create favorites table
        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('property_id');
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            
            // Unique constraint
            $table->unique(['user_id', 'property_id']);
        });

        // Create audit_logs table
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('action', 100);
            $table->string('resource_type', 100);
            $table->uuid('resource_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            
            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index('user_id');
            $table->index('resource_type');
            $table->index('created_at');
        });

        // Create system_settings table
        Schema::create('system_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 255)->unique();
            $table->json('value');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        // Add missing columns to properties table
        Schema::table('properties', function (Blueprint $table) {
            $table->boolean('is_available')->default(true)->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('visits');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('legal_documents');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('users');
    }
};
