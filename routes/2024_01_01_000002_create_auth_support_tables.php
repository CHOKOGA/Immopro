<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table otp_verifications : codes OTP pour email et SMS
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id')->nullable(); // nullable si l'utilisateur n'existe pas encore
            $table->string('identifier'); // email ou numéro de téléphone
            $table->enum('channel', ['email', 'sms']);
            $table->string('code', 6); // code à 6 chiffres hashé
            $table->enum('purpose', ['registration', 'login', 'password_reset', '2fa', 'phone_verification']);
            $table->boolean('is_used')->default(false);
            $table->integer('attempts')->default(0); // nombre de tentatives de validation
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['identifier', 'channel', 'purpose']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id')->nullable(); // null si action anonyme
            $table->string('event');              // ex: user.login, user.failed_login
            $table->string('auditable_type')->nullable(); // morphable
            $table->string('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('tags')->nullable(); // ex: auth, kyc, payment
            $table->timestamps();

            $table->index(['user_id', 'event']);
            $table->index(['auditable_type', 'auditable_id']);
            $table->index('created_at');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
            $table->string('device_name')->nullable(); // ex: "iPhone 14", "Chrome / Windows"

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('otp_verifications');
    }
};
