<?php

// ── routes/dashboards.php ─────────────────────────────────────────────────────

use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ── Public ───────────────────────────────────────────────────────────────
    Route::get('stats/public', [DashboardController::class, 'publicStats'])
         ->middleware('throttle:api')->name('stats.public');

    // ── Authentifiées ─────────────────────────────────────────────────────────
    Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

        // Admin
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get ('dashboard',                  [DashboardController::class, 'adminDashboard']);
            Route::get ('dashboard/live',             [DashboardController::class, 'liveMetrics']);
            Route::get ('dashboard/activity',         [DashboardController::class, 'realtimeActivity']);
            Route::get ('reports/monthly',            [DashboardController::class, 'monthlyReport']);
            Route::post('dashboard/cache/invalidate', [DashboardController::class, 'invalidateCache']);
        });

        // Propriétaire
        Route::middleware('role:owner|agency|admin')->prefix('owner')->group(function () {
            Route::get('dashboard',        [DashboardController::class, 'ownerDashboard']);
            Route::get('reports/export',   [DashboardController::class, 'ownerExcelExport']);
        });

        // Conseiller juridique
        Route::middleware('role:legal|admin')->group(function () {
            Route::get('legal/dashboard',  [DashboardController::class, 'legalDashboard']);
        });
    });
});
