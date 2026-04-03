<?php

use App\Http\Controllers\Api\V1\LegalWorkflowController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes workflow juridique — Module 4
| Préfixe : /api/v1/legal
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

    // ── Soumission à la validation (propriétaire + agence) ───────────────────
    Route::post(
        'properties/{property}/submit-review',
        [LegalWorkflowController::class, 'submit']
    )->middleware('role:owner|agency|admin')->name('legal.submit');

    // ── File de validation (legal + admin) ───────────────────────────────────
    Route::prefix('legal')->name('legal.')->middleware('role:legal|admin')->group(function () {

        // Tableau de bord de la file
        Route::get('queue', [LegalWorkflowController::class, 'queue'])->name('queue');

        // Démarrer la révision
        Route::post('reviews/{review}/start', [LegalWorkflowController::class, 'startReview'])->name('start');

        // Émettre un avis structuré
        Route::post('reviews/{review}/opinion', [LegalWorkflowController::class, 'issueOpinion'])->name('opinion');

        // Lire l'avis d'un dossier
        Route::get('reviews/{review}/opinion', [LegalWorkflowController::class, 'getOpinion'])->name('opinion.get');

        // ── Admin uniquement ─────────────────────────────────────────────────
        Route::middleware('role:admin')->group(function () {
            Route::post('reviews/{review}/assign',   [LegalWorkflowController::class, 'assign'])->name('assign');
            Route::post('reviews/{review}/reassign', [LegalWorkflowController::class, 'reassign'])->name('reassign');
            Route::get('reviewers/{reviewer}/metrics', [LegalWorkflowController::class, 'reviewerMetrics'])->name('metrics');
        });
    });

    // ── Avis lisible par le propriétaire (verdict public uniquement) ─────────
    Route::get(
        'legal/reviews/{review}/opinion',
        [LegalWorkflowController::class, 'getOpinion']
    )->name('legal.opinion.public');
});
