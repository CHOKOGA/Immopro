<?php

// ── routes/reservations.php ───────────────────────────────────────────────────

use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\VisitController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes réservations & visites — Module 5
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'check.account.status'])->group(function () {

    // ── Réservations ─────────────────────────────────────────────────────────
    Route::middleware('role:buyer|admin')->group(function () {
        Route::post('properties/{property}/reserve', [ReservationController::class, 'store'])
             ->name('reservations.store');
    });

    Route::get('reservations/{reservation}',        [ReservationController::class, 'show'])
         ->name('reservations.show');
    Route::delete('reservations/{reservation}',     [ReservationController::class, 'cancel'])
         ->name('reservations.cancel');
    Route::get('buyer/reservations',                [ReservationController::class, 'myReservations'])
         ->name('reservations.mine');

    // ── Visites ───────────────────────────────────────────────────────────────
    Route::get('properties/{property}/visits/available-slots', [VisitController::class, 'availableSlots'])
         ->name('visits.slots');

    Route::post('properties/{property}/visits', [VisitController::class, 'store'])
         ->name('visits.store');

    Route::post  ('visits/{visit}/confirm',       [VisitController::class, 'confirm'])
         ->middleware('role:owner|admin')->name('visits.confirm');
    Route::put   ('visits/{visit}/reschedule',    [VisitController::class, 'reschedule'])
         ->name('visits.reschedule');
    Route::delete('visits/{visit}',               [VisitController::class, 'cancel'])
         ->name('visits.cancel');
    Route::post  ('visits/{visit}/feedback',      [VisitController::class, 'feedback'])
         ->name('visits.feedback');

    // ── Disponibilités propriétaire ───────────────────────────────────────────
    Route::put('owner/availabilities', [VisitController::class, 'setAvailabilities'])
         ->middleware('role:owner|admin')
         ->name('availabilities.set');
});
