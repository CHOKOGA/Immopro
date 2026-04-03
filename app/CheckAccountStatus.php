<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware : vérifie que le compte est actif et non verrouillé.
 * Placé après auth:sanctum pour avoir accès à $request->user().
 */
class CheckAccountStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Compte désactivé. Contactez le support.',
                'code'    => 'ACCOUNT_DISABLED',
            ], 403);
        }

        if ($user->is_locked) {
            return response()->json([
                'message' => "Compte temporairement bloqué jusqu'à {$user->locked_until->format('H:i')}.",
                'code'    => 'ACCOUNT_LOCKED',
            ], 423); // HTTP 423 Locked
        }

        return $next($request);
    }
}
