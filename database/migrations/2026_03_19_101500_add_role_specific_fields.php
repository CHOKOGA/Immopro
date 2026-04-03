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
        // Add missing role-specific fields to users table
        Schema::table('users', function (Blueprint $table) {
            // Professional information for all roles
            $table->string('professional_title', 100)->nullable()->after('bio'); // Avocat, Agent, etc.
            $table->string('bar_number', 50)->nullable()->after('professional_title'); // Numéro barreau
            $table->string('specialization', 255)->nullable()->after('bar_number'); // Spécialisation
            $table->integer('experience_years')->nullable()->after('specialization'); // Années d'expérience
            
            // Business information for agencies/companies
            $table->enum('business_type', ['individual', 'company'])->default('individual')->after('experience_years');
            $table->integer('agent_count')->nullable()->after('business_type'); // Pour agences
            $table->json('service_area')->nullable()->after('agent_count'); // Zone d'intervention
            
            // Preferences for buyers/renters
            $table->json('search_preferences')->nullable()->after('service_area'); // Préférences de recherche
            $table->decimal('budget_min', 15, 2)->nullable()->after('search_preferences');
            $table->decimal('budget_max', 15, 2)->nullable()->after('budget_min');
            $table->json('preferred_locations')->nullable()->after('budget_max'); // Villes/quartiers
            $table->json('preferred_property_types')->nullable()->after('preferred_locations');
            
            // Additional fields
            $table->string('website_url', 255)->nullable()->after('preferred_property_types');
            $table->json('social_media')->nullable()->after('website_url'); // LinkedIn, etc.
            $table->text('about_business')->nullable()->after('social_media');
            
            // Verification and compliance
            $table->enum('verification_status', ['pending', 'submitted', 'under_review', 'verified', 'rejected'])->default('pending')->after('about_business');
            $table->timestamp('verification_completed_at')->nullable()->after('verification_status');
            $table->text('verification_notes')->nullable()->after('verification_completed_at');
            
            // Indexes for performance
            $table->index('verification_status');
            $table->index('business_type');
            $table->index(['role', 'verification_status']);
        });

        // Create role_documents table for role-specific documents
        Schema::create('role_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->enum('document_type', [
                'id_card', 'passport', 'driving_license',
                'bar_registration', 'professional_license', 'diploma', 'certification',
                'company_registration', 'tax_clearance', 'insurance_policy',
                'proof_of_address', 'bank_statement', 'reference_letter',
                'portfolio', 'case_studies', 'client_testimonials'
            ]);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('file_url');
            $table->string('file_hash', 64);
            $table->integer('file_size');
            $table->string('mime_type', 100);
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'expired', 'superseded'])->default('pending');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->uuid('reviewer_id')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('version')->default(1);
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('reviewer_id')->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index('user_id');
            $table->index('document_type');
            $table->index('status');
            $table->index(['user_id', 'document_type']);
            $table->index(['user_id', 'status']);
        });

        // Create user_preferences table for detailed preferences
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            
            // Search preferences for buyers/renters
            $table->enum('search_purpose', ['buy', 'rent', 'invest', 'all'])->default('all');
            $table->json('property_types')->nullable(); // ['apartment', 'house', 'land', 'commercial']
            $table->decimal('price_min', 15, 2)->nullable();
            $table->decimal('price_max', 15, 2)->nullable();
            $table->decimal('surface_min', 8, 2)->nullable();
            $table->decimal('surface_max', 8, 2)->nullable();
            $table->integer('bedrooms_min')->nullable();
            $table->integer('bedrooms_max')->nullable();
            $table->json('features')->nullable(); // ['pool', 'garage', 'garden', 'elevator']
            $table->json('locations')->nullable(); // Cities, neighborhoods
            $table->json('excluded_locations')->nullable();
            
            // Service preferences for professionals
            $table->json('services_offered')->nullable(); // ['property_management', 'sales', 'legal_advice']
            $table->json('target_markets')->nullable(); // ['luxury', 'affordable', 'commercial']
            $table->json('working_hours')->nullable(); // {mon: {open: '09:00', close: '18:00'}, ...}
            $table->json('languages')->nullable(); // ['fr', 'en', 'es']
            
            // Notification preferences
            $table->boolean('email_notifications')->default(true);
            $table->boolean('sms_notifications')->default(false);
            $table->boolean('push_notifications')->default(true);
            $table->json('notification_types')->nullable(); // ['new_properties', 'price_changes', 'messages']
            
            // Privacy preferences
            $table->enum('profile_visibility', ['public', 'registered_only', 'private'])->default('registered_only');
            $table->boolean('show_contact_info')->default(false);
            $table->boolean('allow_direct_messages')->default(true);
            
            $table->timestamps();
            
            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('user_id');
            $table->unique('user_id'); // One preference record per user
        });

        // Create professional_services table for service offerings
        Schema::create('professional_services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->enum('service_category', [
                'property_management', 'sales', 'rentals', 'legal_advice',
                'property_valuation', 'investment_consulting', 'mortgage_brokerage',
                'property_development', 'renovation_advice', 'market_analysis'
            ]);
            $table->string('service_name', 255);
            $table->text('description');
            $table->decimal('price', 15, 2)->nullable(); // For paid services
            $table->string('price_type', 50)->nullable(); // 'fixed', 'percentage', 'hourly'
            $table->json('service_areas')->nullable(); // Geographic coverage
            $table->boolean('is_active')->default(true);
            $table->integer('order_index')->default(0);
            $table->timestamps();
            
            // Foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('user_id');
            $table->index('service_category');
            $table->index(['user_id', 'is_active']);
        });

        // Create role_requirements table to track what's needed for each role
        Schema::create('role_requirements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('role', ['client', 'owner', 'legal_advisor', 'admin', 'super_admin']);
            $table->enum('requirement_type', ['document', 'verification', 'field', 'service']);
            $table->string('requirement_key', 100); // 'id_card', 'bar_registration', 'company_docs'
            $table->string('requirement_name', 255);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->json('validation_rules')->nullable(); // Validation rules for this requirement
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Indexes
            $table->index('role');
            $table->index('requirement_type');
            $table->index(['role', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_requirements');
        Schema::dropIfExists('professional_services');
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('role_documents');
        
        // Remove columns from users table
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'professional_title', 'bar_number', 'specialization', 'experience_years',
                'business_type', 'agent_count', 'service_area', 'search_preferences',
                'budget_min', 'budget_max', 'preferred_locations', 'preferred_property_types',
                'website_url', 'social_media', 'about_business',
                'verification_status', 'verification_completed_at', 'verification_notes'
            ]);
            
            $table->dropIndex(['verification_status', 'business_type']);
        });
    }
};
