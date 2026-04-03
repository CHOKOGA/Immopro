<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables de monétisation SaaS.
 * Plans d'abonnement, souscriptions, boosts de visibilité,
 * marketplace partenaires et configuration des commissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Plans d'abonnement ────────────────────────────────────────────
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();     // gratuit, premium, agence
            $table->string('name');               // "Plan Gratuit", "Plan Premium"
            $table->text('description')->nullable();
            $table->string('target_role');        // owner, agency

            // Tarification
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->default(0);  // remise annuelle
            $table->string('currency', 3)->default('XAF');

            // Limites du plan
            $table->integer('max_properties')->default(3);      // -1 = illimité
            $table->integer('max_photos_per_property')->default(5);
            $table->integer('max_videos_per_property')->default(0);
            $table->integer('max_agents')->default(1);          // pour les agences
            $table->integer('boost_credits_monthly')->default(0); // crédits boost inclus
            $table->boolean('has_analytics')->default(false);
            $table->boolean('has_priority_review')->default(false); // validation accélérée
            $table->boolean('has_api_access')->default(false);
            $table->boolean('has_dedicated_support')->default(false);
            $table->integer('trial_days')->default(0);

            // Facturation
            $table->decimal('commission_discount_pct', 5, 2)->default(0); // remise commission

            $table->json('features')->nullable();   // liste de features marketing
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // ── Abonnements utilisateurs ──────────────────────────────────────
        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreignId('plan_id')->constrained('subscription_plans');

            $table->enum('status', [
                'trial',      // période d'essai
                'active',     // abonnement actif et payé
                'past_due',   // paiement en retard (grace period 3j)
                'cancelled',  // annulé par l'utilisateur (actif jusqu'à fin période)
                'expired',    // expiré sans renouvellement
                'paused',     // suspendu (admin)
            ])->default('trial');

            $table->enum('billing_cycle', ['monthly', 'yearly'])->default('monthly');
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->string('currency', 3)->default('XAF');

            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('cancel_at_period_end')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Renouvellement automatique
            $table->boolean('auto_renew')->default(true);
            $table->string('payment_method')->nullable();       // mtn_momo, orange_money, etc.
            $table->string('payment_phone')->nullable();        // numéro Mobile Money

            // Utilisation courante (mis à jour en temps réel)
            $table->integer('properties_used')->default(0);
            $table->integer('boost_credits_used')->default(0);
            $table->integer('boost_credits_remaining')->default(0);

            $table->uuid('previous_subscription_id')->nullable(); // historique upgrades

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'status']);
            $table->index('current_period_end');
        });

        // ── Factures d'abonnement ─────────────────────────────────────────
        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('subscription_id');
            $table->uuid('user_id');

            $table->string('invoice_number')->unique(); // INV-2025-000001
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('XAF');
            $table->enum('status', ['draft', 'sent', 'paid', 'void'])->default('draft');

            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('pdf_path')->nullable();             // chemin S3

            $table->json('line_items')->nullable();             // détail des lignes
            $table->timestamps();

            $table->foreign('subscription_id')->references('id')->on('user_subscriptions')->onDelete('cascade');
            $table->index(['user_id', 'status']);
        });

        // ── Boosts de visibilité ──────────────────────────────────────────
        Schema::create('property_boosts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('owner_id');
            $table->uuid('subscription_id')->nullable(); // si payé via abonnement

            $table->enum('type', [
                'featured',    // "Bien en vedette" — top de liste
                'highlighted', // cadre coloré sur la carte
                'urgent',      // badge "URGENT" sur la vignette
                'refresh',     // remise à la date du jour (comme neuf)
            ]);

            $table->integer('boost_score_added')->default(50);  // points ajoutés au score
            $table->integer('duration_days');                    // durée du boost
            $table->decimal('price_paid', 10, 2)->default(0);   // 0 si via crédits plan
            $table->string('currency', 3)->default('XAF');
            $table->boolean('is_paid_with_credits')->default(false);

            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('owner_id')->references('id')->on('users');

            $table->index(['property_id', 'is_active', 'ends_at']);
            $table->index('ends_at'); // pour le job d'expiration
        });

        // ── Configuration des commissions ─────────────────────────────────
        // Permet de configurer des taux différents par type, zone, plan
        Schema::create('commission_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');                            // libellé descriptif

            // Conditions d'application (null = s'applique à tous)
            $table->enum('listing_type', ['sale', 'rent', 'both'])->default('both');
            $table->string('city')->nullable();                // ville spécifique
            $table->string('country_code', 5)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('property_categories');
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans');

            // Taux
            $table->decimal('rate', 5, 4);                    // ex: 0.0300 = 3%
            $table->decimal('min_amount', 12, 2)->default(0); // commission minimale
            $table->decimal('max_amount', 12, 2)->nullable();  // commission plafonnée

            $table->integer('priority')->default(0);           // priorité si règles multiples
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['listing_type', 'is_active', 'priority']);
        });

        // ── Marketplace partenaires ───────────────────────────────────────
        Schema::create('marketplace_partners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');                           // compte utilisateur du partenaire

            $table->string('business_name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('type', [
                'notaire',       // étude notariale
                'avocat',        // cabinet d'avocats
                'diagnostiqueur',// expert diagnostics immobiliers
                'architecte',
                'financement',   // courtier en financement
                'assurance',
            ]);

            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country_code', 5)->default('CM');

            // Tarification partenaire
            $table->decimal('monthly_fee', 10, 2)->default(0);   // frais de listing
            $table->decimal('commission_rate', 5, 4)->default(0); // commission sur leads
            $table->string('currency', 3)->default('XAF');

            // Statistiques
            $table->integer('leads_count')->default(0);       // contacts générés
            $table->integer('reviews_count')->default(0);
            $table->decimal('average_rating', 3, 2)->default(0);

            $table->boolean('is_verified')->default(false);    // vérifié par l'admin
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);    // partenaire mis en avant

            $table->json('service_areas')->nullable();         // villes couvertes
            $table->json('certifications')->nullable();        // documents de certification
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['type', 'city', 'is_active']);
            $table->index('is_featured');
        });

        // ── Leads marketplace (contact envoyé à un partenaire) ────────────
        Schema::create('marketplace_leads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('partner_id');
            $table->uuid('sender_id');                         // utilisateur ayant envoyé le lead
            $table->uuid('property_id')->nullable();           // bien concerné

            $table->string('contact_name');
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
            $table->text('message');
            $table->enum('status', ['new', 'contacted', 'converted', 'closed'])->default('new');

            $table->decimal('commission_due', 10, 2)->default(0);
            $table->boolean('commission_paid')->default(false);

            $table->timestamps();

            $table->foreign('partner_id')->references('id')->on('marketplace_partners')->onDelete('cascade');
            $table->index(['partner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_leads');
        Schema::dropIfExists('marketplace_partners');
        Schema::dropIfExists('commission_configs');
        Schema::dropIfExists('property_boosts');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};
