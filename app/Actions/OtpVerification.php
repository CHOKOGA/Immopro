<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

/**
 * Modèle OtpVerification.
 * Gère les codes OTP envoyés par email ou SMS.
 */
class OtpVerification extends Model
{
    protected $fillable = [
        'user_id', 'identifier', 'channel', 'code',
        'purpose', 'is_used', 'attempts', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_used'    => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Génère et persiste un nouveau code OTP.
     * Le code est hashé en base de données.
     */
    public static function generate(
        string $identifier,
        string $channel,
        string $purpose,
        ?string $userId = null
    ): self {
        // Invalider les anciens codes non utilisés pour le même objectif
        static::where('identifier', $identifier)
              ->where('channel', $channel)
              ->where('purpose', $purpose)
              ->where('is_used', false)
              ->delete();

        $rawCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = static::create([
            'user_id'    => $userId,
            'identifier' => $identifier,
            'channel'    => $channel,
            'purpose'    => $purpose,
            'code'       => Hash::make($rawCode),
            'expires_at' => now()->addMinutes(10),
        ]);

        // Stocker le code brut temporairement pour l'envoi (non persisté)
        $otp->raw_code = $rawCode;

        return $otp;
    }

    /**
     * Vérifie un code OTP soumis par l'utilisateur.
     */
    public function verify(string $submittedCode): bool
    {
        if ($this->is_used || $this->isExpired() || $this->attempts >= 3) {
            return false;
        }

        $this->increment('attempts');

        if (! Hash::check($submittedCode, $this->code)) {
            return false;
        }

        $this->update(['is_used' => true]);
        return true;
    }

    /**
     * Vérifie si le code a expiré.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeValid($query)
    {
        return $query->where('is_used', false)
                     ->where('expires_at', '>', now())
                     ->where('attempts', '<', 3);
    }
}
