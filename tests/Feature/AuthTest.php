<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Authentification.
 *
 * Lance avec : php artisan test --filter=AuthTest
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Créer les rôles nécessaires
        foreach (['admin', 'owner', 'buyer', 'legal', 'agency'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }
    }

    // =========================================================================
    // INSCRIPTION
    // =========================================================================

    /** @test */
    public function un_utilisateur_peut_sinscrire_avec_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Kouassi',
            'last_name'             => 'Yao',
            'email'                 => 'kouassi@example.com',
            'password'              => 'SecureP@ss123',
            'password_confirmation' => 'SecureP@ss123',
            'country_code'          => 'CI',
            'role'                  => 'buyer',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'success',
                     'data' => ['user' => ['id', 'first_name', 'last_name', 'email'], 'channel'],
                 ]);

        $this->assertDatabaseHas('users', [
            'email'     => 'kouassi@example.com',
            'kyc_status'=> 'pending',
        ]);
    }

    /** @test */
    public function un_utilisateur_peut_sinscrire_avec_telephone(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Aminata',
            'last_name'             => 'Diallo',
            'phone_number'          => '+237600123456',
            'password'              => 'SecureP@ss123',
            'password_confirmation' => 'SecureP@ss123',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['phone_number' => '+237600123456']);
    }

    /** @test */
    public function linscription_echoue_avec_email_duplique(): void
    {
        User::factory()->create(['email' => 'existant@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Test',
            'last_name'             => 'User',
            'email'                 => 'existant@example.com',
            'password'              => 'SecureP@ss123',
            'password_confirmation' => 'SecureP@ss123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    // =========================================================================
    // CONNEXION
    // =========================================================================

    /** @test */
    public function un_utilisateur_peut_se_connecter(): void
    {
        $user = User::factory()->create([
            'email'              => 'user@example.com',
            'password'           => Hash::make('SecureP@ss123'),
            'email_verified_at'  => now(),
            'two_factor_enabled' => false,
        ]);
        $user->assignRole('buyer');

        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'user@example.com',
            'password'   => 'SecureP@ss123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => ['user', 'access_token', 'refresh_token', 'expires_in'],
                 ]);
    }

    /** @test */
    public function la_connexion_echoue_avec_mauvais_mot_de_passe(): void
    {
        $user = User::factory()->create([
            'email'             => 'user@example.com',
            'password'          => Hash::make('CorrectPass123'),
            'email_verified_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'user@example.com',
            'password'   => 'WrongPassword',
        ]);

        $response->assertStatus(422);

        // Vérifier que les tentatives sont incrémentées
        $this->assertEquals(1, $user->fresh()->failed_login_attempts);
    }

    /** @test */
    public function le_compte_est_bloque_apres_5_tentatives(): void
    {
        $user = User::factory()->create([
            'email'                 => 'user@example.com',
            'password'              => Hash::make('CorrectPass123'),
            'email_verified_at'     => now(),
            'failed_login_attempts' => 4,
        ]);

        // 5ème tentative → doit déclencher le blocage
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'user@example.com',
            'password'   => 'WrongPassword',
        ]);

        $this->assertNotNull($user->fresh()->locked_until);
        $this->assertTrue($user->fresh()->locked_until->isFuture());
    }

    /** @test */
    public function le_login_retourne_2fa_token_si_active(): void
    {
        $user = User::factory()->create([
            'email'              => 'user2fa@example.com',
            'password'           => Hash::make('SecureP@ss123'),
            'email_verified_at'  => now(),
            'two_factor_enabled' => true,
            'two_factor_secret'  => 'JBSWY3DPEHPK3PXP', // secret de test
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'user2fa@example.com',
            'password'   => 'SecureP@ss123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['requires_2fa' => true])
                 ->assertJsonStructure(['data' => ['two_factor_token', 'method']]);
    }

    // =========================================================================
    // DÉCONNEXION
    // =========================================================================

    /** @test */
    public function un_utilisateur_authentifie_peut_se_deconnecter(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
                         ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
                 ->assertJsonFragment(['success' => true]);

        // Vérifier que le token est révoqué
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    // =========================================================================
    // VÉRIFICATION OTP
    // =========================================================================

    /** @test */
    public function un_otp_valide_vérifie_lemail(): void
    {
        $user = User::factory()->create([
            'email'              => 'verify@example.com',
            'email_verified_at'  => null,
        ]);

        // Simuler la génération d'un OTP
        $otpService = app(OtpService::class);
        $otp = \App\Models\OtpVerification::generate('verify@example.com', 'email', 'registration', $user->id);

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'user_id' => $user->id,
            'code'    => $otp->raw_code,
            'channel' => 'email',
        ]);

        $response->assertStatus(200);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    // =========================================================================
    // RÉINITIALISATION MOT DE PASSE
    // =========================================================================

    /** @test */
    public function le_reset_password_fonctionne_avec_otp_valide(): void
    {
        $user = User::factory()->create([
            'email'             => 'reset@example.com',
            'email_verified_at' => now(),
        ]);

        $otp = \App\Models\OtpVerification::generate('reset@example.com', 'email', 'password_reset', $user->id);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'identifier'            => 'reset@example.com',
            'code'                  => $otp->raw_code,
            'password'              => 'NewSecureP@ss456',
            'password_confirmation' => 'NewSecureP@ss456',
        ]);

        $response->assertStatus(200);
        $this->assertTrue(Hash::check('NewSecureP@ss456', $user->fresh()->password));
    }

    // =========================================================================
    // PROFIL
    // =========================================================================

    /** @test */
    public function un_utilisateur_non_authentifie_ne_peut_pas_acceder_au_profil(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    /** @test */
    public function lutilisateur_peut_voir_son_profil(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('buyer');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
                         ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data' => ['id', 'first_name', 'email', 'roles']]);
    }
}
