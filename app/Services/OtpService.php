<?php

namespace App\Services\Auth;

use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\Auth\OtpNotification;
use Illuminate\Validation\ValidationException;

/**
 * Service de gestion des codes OTP.
 * Supporte l'envoi par email et SMS.
 */
class OtpService
{
    /**
     * Génère et envoie un code OTP via le canal spécifié.
     */
    public function send(User $user, string $identifier, string $channel, string $purpose): void
    {
        $otp = OtpVerification::generate($identifier, $channel, $purpose, $user->id);

        // Envoi via la notification Laravel (email ou SMS selon le canal)
        $user->notify(new OtpNotification($otp->raw_code, $purpose, $channel));
    }

    /**
     * Vérifie un code OTP soumis par l'utilisateur.
     *
     * @throws ValidationException
     */
    public function verify(string $identifier, string $code, string $purpose): bool
    {
        $otp = OtpVerification::where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->valid()
            ->latest()
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages(['code' => 'Code expiré ou introuvable.']);
        }

        if (! $otp->verify($code)) {
            $remaining = max(0, 3 - $otp->fresh()->attempts);
            throw ValidationException::withMessages([
                'code' => $remaining > 0
                    ? "Code invalide. {$remaining} tentative(s) restante(s)."
                    : 'Code invalide. Trop de tentatives, demandez un nouveau code.',
            ]);
        }

        return true;
    }

    /**
     * Vérifie un code OTP et marque l'email/téléphone comme vérifié.
     *
     * @throws ValidationException
     */
    public function verifyAndConfirmUser(User $user, string $code, string $channel): void
    {
        $identifier = $channel === 'email' ? $user->email : $user->phone_number;
        $this->verify($identifier, $code, 'registration');

        $field = $channel === 'email' ? 'email_verified_at' : 'phone_verified_at';
        $user->update([$field => now()]);
    }
}
