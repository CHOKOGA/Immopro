<?php

namespace App\Services\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Service d'audit.
 * Enregistre toutes les actions sensibles pour la traçabilité.
 */
class AuditService
{
    /**
     * Enregistre une action dans les logs d'audit.
     *
     * @param string      $event     Identifiant de l'événement (ex: user.login)
     * @param User|null   $user      Utilisateur concerné
     * @param Model|null  $subject   Entité concernée (polymorphique)
     * @param array|null  $oldValues Valeurs avant modification
     * @param array|null  $newValues Valeurs après modification
     * @param string|null $tags      Tags CSV pour filtrage (ex: 'auth,security')
     */
    public function log(
        string  $event,
        ?User   $user = null,
        ?Model  $subject = null,
        ?array  $oldValues = null,
        ?array  $newValues = null,
        ?string $tags = null
    ): void {
        AuditLog::create([
            'user_id'         => $user?->id,
            'event'           => $event,
            'auditable_type'  => $subject ? get_class($subject) : null,
            'auditable_id'    => $subject?->getKey(),
            'old_values'      => $oldValues,
            'new_values'      => $newValues,
            'ip_address'      => request()->ip(),
            'user_agent'      => request()->userAgent(),
            'url'             => request()->fullUrl(),
            'tags'            => $tags,
        ]);
    }
}
