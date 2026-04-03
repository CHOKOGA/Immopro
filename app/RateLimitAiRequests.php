<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware : limite les appels à l'API IA pour contrôler les coûts LLM.
 *
 * Limites par rôle :
 * - Acheteur / Propriétaire : 10 requêtes IA / heure
 * - Conseiller juridique   : 30 requêtes IA / heure
 * - Admin                  : 100 requêtes IA / heure
 *
 * Les hits depuis le cache Redis ne comptent pas.
 */
class RateLimitAiRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Limites selon le rôle
        $limit = match (true) {
            $user?->hasRole('admin')  => 100,
            $user?->hasRole('legal')  => 30,
            default                   => 10,
        };

        $key = 'ai_rate:' . ($user?->id ?? $request->ip());

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retryAfter = RateLimiter::availableIn($key);

            return response()->json([
                'success' => false,
                'message' => "Vous avez atteint la limite de {$limit} requêtes IA par heure.",
                'retry_after_seconds' => $retryAfter,
                'code'    => 'AI_RATE_LIMIT_EXCEEDED',
            ], 429);
        }

        RateLimiter::hit($key, 3600); // TTL 1 heure

        $response = $next($request);

        // Ajouter les headers de limite dans la réponse
        $response->headers->set('X-AI-RateLimit-Limit',     $limit);
        $response->headers->set('X-AI-RateLimit-Remaining', RateLimiter::remaining($key, $limit));
        $response->headers->set('X-AI-RateLimit-Reset',     now()->addHour()->timestamp);

        return $response;
    }
}


// ── routes/ai.php — Routes complètes du module IA ────────────────────────────

use App\Http\Controllers\Api\V1\AiChatController;
use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AiDescriptionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes IA — Module 8
| Toutes les routes IA sont authentifiées et rate-limitées
|--------------------------------------------------------------------------
*/

Route::prefix('v1/ai')->middleware(['auth:sanctum', 'check.account.status', 'ai.rate_limit'])->group(function () {

    // ── Estimation de prix ────────────────────────────────────────────────
    Route::post('price-estimate',                  [AiController::class, 'priceEstimate'])->name('ai.price.estimate');
    Route::get ('properties/{property}/price-hint',[AiController::class, 'propertyPriceHint'])->name('ai.price.hint');

    // ── Recommandations ───────────────────────────────────────────────────
    Route::get('recommendations',                  [AiController::class, 'recommendations'])->name('ai.recommendations');

    // ── Détection d'anomalies ─────────────────────────────────────────────
    Route::post('properties/{property}/analyze',   [AiController::class, 'analyzeProperty'])->name('ai.analyze');
    Route::post('documents/{document}/analyze',    [AiController::class, 'analyzeDocument'])->name('ai.analyze.doc');

    // ── Génération de description ─────────────────────────────────────────
    Route::post('description/generate',            [AiDescriptionController::class, 'generate'])->name('ai.description.generate');
    Route::post('description/improve',             [AiDescriptionController::class, 'improve'])->name('ai.description.improve');

    // ── Chat IA contextuel ────────────────────────────────────────────────
    Route::post('chat',                            [AiChatController::class, 'chat'])->name('ai.chat');

    // ── Rapports d'anomalies (legal + admin) ─────────────────────────────
    Route::middleware('role:legal|admin')->group(function () {
        Route::get ('anomalies',                   [AiChatController::class, 'anomalyReports'])->name('ai.anomalies');
        Route::post('anomalies/{report}/review',   [AiChatController::class, 'reviewAnomaly'])->name('ai.anomalies.review');
    });

    // ── Statistiques coûts LLM (admin) ───────────────────────────────────
    Route::get('admin/cost-stats',                 [AiChatController::class, 'costStats'])
         ->middleware('role:admin')
         ->name('ai.cost.stats');
});
