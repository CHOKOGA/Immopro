<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Fortify\TwoFactorAuthenticatable;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'first_name',
        'last_name', 
        'email',
        'phone',
        'birth_date',
        'gender',
        'password_hash',
        'password_confirmation',
        'role',
        'kyc_status',
        'kyc_rejection_reason',
        'is_active',
        'is_verified',
        'email_verified_at',
        'phone_verified_at',
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_backup_codes',
        'last_login_at',
        'last_login_ip',
        'failed_login_attempts',
        'locked_until',
        'avatar_url',
        'bio',
        'company_name',
        'company_registration',
        'tax_id',
        'preferred_language',
        'timezone',
        'notification_preferences',
        'privacy_settings',
        'subscription_tier',
        'subscription_expires_at',
        // Role-specific fields
        'professional_title',
        'bar_number',
        'specialization',
        'experience_years',
        'business_type',
        'agent_count',
        'service_area',
        'search_preferences',
        'budget_min',
        'budget_max',
        'preferred_locations',
        'preferred_property_types',
        'website_url',
        'social_media',
        'about_business',
        'verification_status',
        'verification_completed_at',
        'verification_notes',
    ];

    protected $hidden = [
        'password_hash',
        'two_factor_secret',
        'two_factor_backup_codes',
        'remember_token',
    ];

    /**
     * Get the password attribute for authentication.
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Set the password attribute with hashing.
     */
    public function setPasswordAttribute($value)
    {
        $this->attributes['password_hash'] = Hash::make($value);
    }

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'birth_date' => 'date',
        'kyc_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'locked_until' => 'datetime',
        'subscription_expires_at' => 'datetime',
        'verification_completed_at' => 'datetime',
        'two_factor_backup_codes' => 'array',
        'notification_preferences' => 'json',
        'privacy_settings' => 'json',
        'service_area' => 'json',
        'search_preferences' => 'json',
        'preferred_locations' => 'json',
        'preferred_property_types' => 'json',
        'social_media' => 'json',
        'failed_login_attempts' => 'integer',
        'experience_years' => 'integer',
        'agent_count' => 'integer',
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
    ];

    protected $appends = [
        'full_name',
        'initials',
        'is_premium',
        'can_create_properties',
        'subscription_status',
    ];

    // ==================== RELATIONS ====================

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'favorites');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function legalDocuments(): HasMany
    {
        return $this->hasMany(LegalDocument::class);
    }

    public function reviewedDocuments(): HasMany
    {
        return $this->hasMany(LegalDocument::class, 'legal_reviewer_id');
    }

    public function roleDocuments(): HasMany
    {
        return $this->hasMany(RoleDocument::class);
    }

    public function userPreferences(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function professionalServices(): HasMany
    {
        return $this->hasMany(ProfessionalService::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // ==================== ACCESSORS & MUTATORS ====================

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    /**
     * Vérifie si le compte est verrouillé.
     */
    public function getIsLockedAttribute(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    /**
     * Vérifie si l'identité est vérifiée (email ou téléphone).
     */
    public function getIsVerifiedAttribute(): bool
    {
        return $this->email_verified_at !== null || $this->phone_verified_at !== null;
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Vérifie un code TOTP 2FA.
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (! $this->two_factor_enabled || ! $this->two_factor_secret) {
            return false;
        }

        $google2fa = new Google2FA();
        return $google2fa->verifyKey($this->two_factor_secret, $code, 2); // fenêtre de 2 périodes
    }

    /**
     * Incrémente les tentatives de connexion échouées.
     * Verrouille le compte après 5 tentatives pendant 15 minutes.
     */
    public function incrementFailedLoginAttempts(): void
    {
        $this->increment('failed_login_attempts');

        if ($this->failed_login_attempts >= 5) {
            $this->update(['locked_until' => now()->addMinutes(15)]);
        }
    }

    /**
     * Réinitialise les tentatives après une connexion réussie.
     */
    public function resetFailedLoginAttempts(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
            'last_login_at'         => now(),
            'last_login_ip'         => request()->ip(),
        ]);
    }

    /**
     * Génère des codes de récupération 2FA (8 codes à usage unique).
     */
    public function generateRecoveryCodes(): array
    {
        $codes = collect()->times(8, fn() => strtoupper(str()->random(10)))->all();
        $this->update(['two_factor_recovery_codes' => $codes]);
        return $codes;
    }

    /**
     * Utilise un code de récupération 2FA (le supprime après usage).
     */
    public function useRecoveryCode(string $code): bool
    {
        $codes = collect($this->two_factor_recovery_codes);
        $index = $codes->search(fn($c) => hash_equals($c, $code));

        if ($index === false) {
            return false;
        }

        $codes->forget($index);
        $this->update(['two_factor_recovery_codes' => $codes->values()->all()]);
        return true;
    }

    // =========================================================================
    // ACCESSORS & MUTATORS
    // =========================================================================

    /**
     * Get user's initials
     */
    public function getInitialsAttribute(): string
    {
        $firstName = $this->first_name ? $this->first_name[0] : '';
        $lastName = $this->last_name ? $this->last_name[0] : '';
        return strtoupper($firstName . $lastName);
    }

    /**
     * Check if user has premium subscription
     */
    public function getIsPremiumAttribute(): bool
    {
        return in_array($this->subscription_tier, ['premium', 'enterprise']);
    }

    /**
     * Check if user can create properties
     */
    public function getCanCreatePropertiesAttribute(): bool
    {
        return $this->role === 'owner' || $this->is_premium;
    }

    /**
     * Get subscription status
     */
    public function getSubscriptionStatusAttribute(): string
    {
        if ($this->subscription_ends_at && now()->gt($this->subscription_ends_at)) {
            return 'expired';
        }
        
        return $this->subscription_tier ?? 'free';
    }

    // =========================================================================
    // AUTHENTICATION METHODS
    // =========================================================================

    /**
     * Verify user password
     */
    public function verifyPassword(string $password): bool
    {
        return Hash::check($password, $this->password_hash);
    }

    /**
     * Record failed login attempt
     */
    public function recordFailedLogin(): void
    {
        $this->increment('failed_login_attempts');
        
        if ($this->failed_login_attempts >= 5) {
            $this->update([
                'locked_until' => now()->addMinutes(15),
            ]);
        }
    }

    /**
     * Check if user can attempt login
     */
    public function canAttemptLogin(): bool
    {
        if ($this->locked_until && now()->lt($this->locked_until)) {
            return false;
        }
        
        return true;
    }

    /**
     * Record successful login
     */
    public function recordSuccessfulLogin(?string $ip = null): void
    {
        $this->clearFailedLoginAttempts();
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ip ?? request()->ip(),
        ]);
    }

    /**
     * Send email verification
     */
    public function sendEmailVerification(): void
    {
        // Pour le MVP, on simule l'envoi d'email
        // En production, utiliser Laravel Notification ou Mail
        $this->update([
            'email_verified_at' => null, // Sera mis à jour quand l'utilisateur clique sur le lien
        ]);
    }

    /**
     * Clear failed login attempts
     */
    public function clearFailedLoginAttempts(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ]);
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function otpVerifications(): HasMany
    {
        return $this->hasMany(OtpVerification::class);
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Filtre les utilisateurs actifs et non verrouillés.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->where(fn($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', now()));
    }

    /**
     * Filtre par statut KYC.
     */
    public function scopeKycVerified($query)
    {
        return $query->where('kyc_status', 'verified');
    }
}
