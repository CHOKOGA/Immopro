<?php

use App\Http\Controllers\Api\V1\DocumentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes documents & conformité — Module 3
| Toutes les routes sont authentifiées (aucun accès anonyme aux documents)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

    // ── Documents d'un bien ──────────────────────────────────────────────────

    // Liste des documents (filtrée selon le rôle)
    Route::get('properties/{property}/documents', [DocumentController::class, 'index'])
         ->name('documents.index');

    // Types requis + statut de soumission (checklist)
    Route::get('properties/{property}/documents/types', [DocumentController::class, 'requiredTypes'])
         ->name('documents.types');

    // Rapport de conformité du dossier
    Route::get('properties/{property}/documents/compliance', [DocumentController::class, 'compliance'])
         ->name('documents.compliance');

    // Upload (propriétaire + admin uniquement)
    Route::post('properties/{property}/documents', [DocumentController::class, 'store'])
         ->middleware('role:owner|admin|agency')
         ->name('documents.store');

    // ── Actions sur un document spécifique ───────────────────────────────────

    // URL signée temporaire (15 min) — selon droits par rôle
    Route::get('documents/{document}/url', [DocumentController::class, 'getUrl'])
         ->name('documents.url');

    // URL forensique avec watermark personnalisé (legal + admin)
    Route::get('documents/{document}/forensic-url', [DocumentController::class, 'getForensicUrl'])
         ->middleware('role:legal|admin')
         ->name('documents.forensic-url');

    // Approbation et rejet (legal + admin uniquement)
    Route::post('documents/{document}/approve', [DocumentController::class, 'approve'])
         ->middleware('role:legal|admin')
         ->name('documents.approve');

    Route::post('documents/{document}/reject', [DocumentController::class, 'reject'])
         ->middleware('role:legal|admin')
         ->name('documents.reject');

    // Suppression (propriétaire + admin, document pending uniquement)
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])
         ->name('documents.destroy');

    // Journal des consultations (legal + admin)
    Route::get('documents/{document}/history', [DocumentController::class, 'accessHistory'])
         ->middleware('role:legal|admin')
         ->name('documents.history');
});
