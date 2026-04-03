<?php

// ── routes/properties.php ────────────────────────────────────────────────────

use App\Http\Controllers\Api\V1\PropertyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes biens immobiliers — Module 2
| Préfixe : /api/v1
|--------------------------------------------------------------------------
*/

// ── Routes publiques (lecture seule, bien publiés) ───────────────────────────
Route::prefix('v1')->group(function () {

    Route::middleware('throttle:api')->group(function () {
        // Recherche et liste
        Route::get('properties', [PropertyController::class, 'index'])
             ->name('properties.index');

        // Détail d'un bien (par slug — SEO-friendly)
        Route::get('properties/{slug}', [PropertyController::class, 'show'])
             ->name('properties.show')
             ->where('slug', '[a-z0-9\-]+');
    });
});

// ── Routes authentifiées ──────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

    // ── Propriétaire : gestion de son portefeuille ──────────────────────────
    Route::middleware('role:owner|admin|agency')->group(function () {
        Route::post  ('properties',                      [PropertyController::class, 'store']);
        Route::put   ('properties/{property}',           [PropertyController::class, 'update']);
        Route::delete('properties/{property}',           [PropertyController::class, 'destroy']);
        Route::post  ('properties/{property}/submit',    [PropertyController::class, 'submit']);

        // Médias
        Route::post  ('properties/{property}/media',          [PropertyController::class, 'uploadMedia']);
        Route::delete('properties/{property}/media/{media}',  [PropertyController::class, 'deleteMedia']);
        Route::put   ('properties/{property}/media/reorder',  [PropertyController::class, 'reorderMedia']);

        // Statistiques propriétaire
        Route::get('owner/properties/stats', [PropertyController::class, 'ownerStats']);
    });

    // ── Conseiller juridique & Admin : workflow de validation ───────────────
    Route::middleware('role:legal|admin')->group(function () {
        Route::post('properties/{property}/approve',          [PropertyController::class, 'approve']);
        Route::post('properties/{property}/request-revision', [PropertyController::class, 'requestRevision']);
    });

    // ── Acheteur / tout utilisateur connecté : favoris ──────────────────────
    Route::post('properties/{property}/favorite', [PropertyController::class, 'toggleFavorite']);
});
