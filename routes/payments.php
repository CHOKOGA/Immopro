<?php

// ── routes/payments.php ───────────────────────────────────────────────────────

use App\Http\Controllers\Api\V1\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes paiements — Module 6
|--------------------------------------------------------------------------
*/

// ── Webhooks publics (sans auth) ─────────────────────────────────────────────
Route::prefix('v1/webhooks')->group(function () {
    Route::post('mtn-momo',     [PaymentController::class, 'webhookMtn'])
         ->middleware('throttle:100,1')
         ->name('webhooks.mtn');
    Route::post('orange-money', [PaymentController::class, 'webhookOrange'])
         ->middleware('throttle:100,1')
         ->name('webhooks.orange');
});

// ── Routes authentifiées ──────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

    // Initier un paiement
    Route::post('reservations/{reservation}/pay',              [PaymentController::class, 'initiate'])
         ->name('payments.initiate');

    // Plan fractionné
    Route::post('reservations/{reservation}/installment-plan', [PaymentController::class, 'createInstallmentPlan'])
         ->name('payments.installment-plan');

    // Escrow
    Route::post('reservations/{reservation}/escrow',           [PaymentController::class, 'createEscrow'])
         ->name('payments.escrow.create');
    Route::post('escrow/{escrow}/release',                     [PaymentController::class, 'releaseEscrow'])
         ->middleware('role:admin')->name('payments.escrow.release');

    // Statut et reçu
    Route::get('transactions/{transaction}/status',  [PaymentController::class, 'checkStatus'])
         ->name('payments.status');
    Route::get('transactions/{transaction}/receipt', [PaymentController::class, 'receipt'])
         ->name('payments.receipt');

    // Remboursement (admin uniquement)
    Route::post('transactions/{transaction}/refund', [PaymentController::class, 'refund'])
         ->middleware('role:admin')->name('payments.refund');

    // Export et stats (admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('admin/payments/export', [PaymentController::class, 'export'])
             ->name('payments.export');
        Route::get('admin/payments/stats',  [PaymentController::class, 'revenueStats'])
             ->name('payments.stats');
    });
});
