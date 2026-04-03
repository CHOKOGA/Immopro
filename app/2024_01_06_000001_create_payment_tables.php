<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : tables du système de paiement.
 * Transactions, paiements fractionnés, escrow, commissions et webhooks.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Transactions principales ──────────────────────────────────────
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reservation_id');
            $table->uuid('payer_id');              // acheteur
            $table->uuid('payee_id');              // propriétaire
            $table->uuid('processed_by')->nullable(); // admin ayant forcé si besoin

            // --- Montants ---
            $table->decimal('amount', 15, 2);          // montant total de la transaction
            $table->decimal('platform_fee', 12, 2)->default(0);   // commission plateforme
            $table->decimal('net_amount', 12, 2);       // montant net reversé au propriétaire
            $table->string('currency', 3)->default('XAF');

            // --- Fournisseur de paiement ---
            $table->enum('provider', ['mtn_momo', 'orange_money', 'bank_transfer', 'escrow', 'manual']);
            $table->string('provider_reference')->nullable()->unique(); // ref externe provider
            $table->string('provider_status')->nullable();             // statut brut du provider
            $table->json('provider_metadata')->nullable();             // réponse complète provider

            // --- État de la transaction ---
            $table->enum('status', [
                'pending',    // initiée, en attente du provider
                'processing', // en cours de traitement (USSD, push)
                'completed',  // paiement confirmé
                'failed',     // échec du paiement
                'cancelled',  // annulée avant traitement
                'refunded',   // remboursée
                'disputed',   // contestée
            ])->default('pending');

            // --- Type de transaction ---
            $table->enum('type', [
                'full_payment',     // paiement intégral
                'deposit',          // acompte (paiement fractionné)
                'installment',      // versement planifié
                'commission',       // commission plateforme
                'refund',           // remboursement
                'escrow_release',   // déblocage escrow
            ]);

            // --- Idempotence & sécurité ---
            $table->string('idempotency_key')->unique(); // clé d'idempotence (UUID v4)
            $table->string('reference')->unique();        // REF-PAY-YYYYMMDD-XXXX

            // --- Timestamps métier ---
            $table->timestamp('initiated_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();

            // --- Retry ---
            $table->integer('attempt_count')->default(1);
            $table->timestamp('next_retry_at')->nullable();

            // --- Reçu ---
            $table->string('receipt_path')->nullable();      // chemin S3 du PDF
            $table->timestamp('receipt_generated_at')->nullable();

            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
            $table->foreign('payer_id')->references('id')->on('users');
            $table->foreign('payee_id')->references('id')->on('users');

            $table->index(['reservation_id', 'status']);
            $table->index(['payer_id', 'status']);
            $table->index(['provider', 'status']);
            $table->index('next_retry_at');
        });

        // ── Plan de paiement fractionné ───────────────────────────────────
        Schema::create('payment_installment_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reservation_id')->unique(); // 1 plan par réservation
            $table->uuid('created_by');

            $table->integer('total_installments');    // 2 ou 3
            $table->integer('paid_installments')->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('currency', 3)->default('XAF');

            $table->enum('status', ['active', 'completed', 'defaulted', 'cancelled'])->default('active');
            $table->timestamp('defaulted_at')->nullable();

            $table->timestamps();
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
        });

        Schema::create('payment_installments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('plan_id');
            $table->uuid('transaction_id')->nullable(); // rempli après paiement

            $table->integer('installment_number');    // 1, 2, 3
            $table->decimal('amount', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('currency', 3)->default('XAF');
            $table->timestamp('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->enum('status', ['pending', 'paid', 'overdue', 'waived'])->default('pending');

            $table->timestamps();
            $table->foreign('plan_id')->references('id')->on('payment_installment_plans')->onDelete('cascade');
            $table->index(['plan_id', 'status']);
            $table->index('due_date');
        });

        // ── Comptes escrow ────────────────────────────────────────────────
        Schema::create('escrow_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reservation_id')->unique();
            $table->uuid('buyer_id');
            $table->uuid('seller_id');

            $table->decimal('amount', 15, 2);
            $table->decimal('amount_released', 12, 2)->default(0);
            $table->string('currency', 3)->default('XAF');

            $table->enum('status', [
                'funded',       // fonds reçus et séquestrés
                'partially_released', // partiellement libéré
                'released',     // totalement libéré au vendeur
                'refunded',     // remboursé à l'acheteur
                'disputed',     // en litige
            ])->default('funded');

            $table->timestamp('funded_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('release_conditions_met_at')->nullable();
            $table->text('release_conditions')->nullable(); // conditions de déblocage
            $table->uuid('released_by')->nullable();

            $table->timestamps();
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
        });

        // ── Webhooks reçus ────────────────────────────────────────────────
        Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider');               // mtn_momo, orange_money, etc.
            $table->string('event_type');             // payment.success, payment.failed, etc.
            $table->string('provider_event_id')->nullable(); // déduplication
            $table->json('payload');                  // corps complet du webhook
            $table->string('signature')->nullable();  // HMAC reçu dans le header
            $table->boolean('signature_valid')->default(false);
            $table->enum('processing_status', ['received', 'processing', 'processed', 'failed', 'ignored'])->default('received');
            $table->text('processing_error')->nullable();
            $table->uuid('transaction_id')->nullable(); // transaction mise à jour
            $table->integer('retry_count')->default(0);
            $table->timestamps();

            $table->unique(['provider', 'provider_event_id']); // idempotence
            $table->index(['processing_status', 'created_at']);
        });

        // ── Commissions ───────────────────────────────────────────────────
        Schema::create('payment_commissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('transaction_id');
            $table->uuid('property_id');

            $table->decimal('base_amount', 15, 2);    // montant de base (prix bien)
            $table->decimal('rate', 5, 4);             // taux ex: 0.0300 = 3%
            $table->decimal('commission_amount', 12, 2); // montant calculé
            $table->string('currency', 3)->default('XAF');
            $table->enum('type', ['platform', 'agency', 'legal', 'referral'])->default('platform');

            $table->enum('status', ['pending', 'paid', 'waived'])->default('pending');
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
            $table->foreign('transaction_id')->references('id')->on('payment_transactions')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_commissions');
        Schema::dropIfExists('payment_webhooks');
        Schema::dropIfExists('escrow_accounts');
        Schema::dropIfExists('payment_installments');
        Schema::dropIfExists('payment_installment_plans');
        Schema::dropIfExists('payment_transactions');
    }
};
