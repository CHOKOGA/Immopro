<?php

// ── routes/ai.php ─────────────────────────────────────────────────────────────

use App\Http\Controllers\Api\V1\AiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes IA — Module 8
| Toutes protégées par auth:sanctum + throttle dédié (coût API Claude)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

    // ── AI System Access Endpoint ─────────────────────────────────────────────────
    Route::get('system/access', [AiController::class, 'systemAccess'])
         ->name('ai.system.access');
    Route::get('system/documentation', [AiController::class, 'systemDocumentation'])
         ->name('ai.system.documentation');
    Route::get('system/health', [AiController::class, 'systemHealth'])
         ->name('ai.system.health');

    // ── Génération de descriptions IA ─────────────────────────────────────────
    Route::post('properties/{property}/ai/description',         [\App\Http\Controllers\Api\V1\AiDescriptionController::class, 'generate'])
         ->middleware('throttle:3,60')->name('ai.description.generate');
    Route::post('properties/{property}/ai/description/approve', [\App\Http\Controllers\Api\V1\AiDescriptionController::class, 'approve'])
         ->name('ai.description.approve');
    Route::get('properties/{property}/ai/improvements',         [\App\Http\Controllers\Api\V1\AiDescriptionController::class, 'improvements'])
         ->middleware('throttle:5,60')->name('ai.improvements');

    // ── Tracking comportemental ───────────────────────────────────────────────
    Route::post('ai/track-interaction', [\App\Http\Controllers\Api\V1\AiDescriptionController::class, 'trackInteraction'])
         ->name('ai.track');
    Route::get('ai/user-profile',       [\App\Http\Controllers\Api\V1\AiDescriptionController::class, 'userProfile'])
         ->name('ai.user-profile');

    // ── Estimation de prix ────────────────────────────────────────────────────
    // Throttle : 5 estimations par heure (API payante)
    Route::post('properties/{property}/ai/price-estimate', [AiController::class, 'priceEstimate'])
         ->middleware('throttle:5,60')
         ->name('ai.price-estimate');

    // ── Recommandations personnalisées ────────────────────────────────────────
    Route::get('me/recommendations',                              [AiController::class, 'recommendations'])
         ->middleware('throttle:10,60')
         ->name('ai.recommendations');

    Route::post('recommendations/{recommendation}/click',         [AiController::class, 'trackRecommendationClick'])
         ->name('ai.recommendations.click');

    // ── Analyse documentaire IA (conseiller + admin) ──────────────────────────
    Route::post('documents/{document}/ai/analyze',               [AiController::class, 'analyzeDocument'])
         ->middleware(['role:legal|admin', 'throttle:20,60'])
         ->name('ai.document.analyze');

    // ── Détection d'anomalies (admin uniquement) ──────────────────────────────
    Route::middleware('role:admin')->group(function () {
        Route::get ('admin/ai/anomalies',                         [AiController::class, 'anomalies'])
             ->name('ai.anomalies.index');
        Route::post('admin/ai/anomalies/{anomaly}/resolve',       [AiController::class, 'resolveAnomaly'])
             ->name('ai.anomalies.resolve');
        Route::post('properties/{property}/ai/detect-anomalies',  [AiController::class, 'detectPropertyAnomalies'])
             ->middleware('throttle:10,60')
             ->name('ai.anomalies.detect');
    });
});
