<?php

// Dans App\Providers\AppServiceProvider::boot()
// Ou dans un RouteServiceProvider dédié

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/*
|--------------------------------------------------------------------------
| Configuration du Rate Limiting — Module Auth
|--------------------------------------------------------------------------
| À placer dans AppServiceProvider::boot() ou un fichier de config dédié.
*/

RateLimiter::for('auth', function (Request $request) {
    // 10 tentatives par minute par IP pour les routes d'auth sensibles
    return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Trop de tentatives. Réessayez dans 1 minute.',
                        'code'    => 'RATE_LIMIT_EXCEEDED',
                    ], 429);
                });
});

RateLimiter::for('api', function (Request $request) {
    // 60 requêtes/minute pour les utilisateurs authentifiés, 30 pour les anonymes
    return $request->user()
        ? Limit::perMinute(60)->by($request->user()->id)
        : Limit::perMinute(30)->by($request->ip());
});

RateLimiter::for('otp', function (Request $request) {
    // Max 3 renvois OTP par heure par identifiant
    return Limit::perHour(3)
                ->by($request->input('identifier', $request->ip()));
});
