<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Client\PropertyController as ClientPropertyController;
use App\Http\Controllers\Client\ReservationController as ClientReservationController;
use App\Http\Controllers\Client\PaymentController as ClientPaymentController;
use App\Http\Controllers\Owner\PropertyController as OwnerPropertyController;
use App\Http\Controllers\Owner\ReservationController as OwnerReservationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\LegalController;

// Routes CLIENT
Route::prefix('client')->middleware(['auth', 'role:client'])->group(function () {
    // Propriétés
    Route::get('/properties', [ClientPropertyController::class, 'index']);
    Route::get('/properties/{property}', [ClientPropertyController::class, 'show']);
    Route::post('/properties/{property}/favorite', [ClientPropertyController::class, 'toggleFavorite']);
    Route::post('/properties/compare', [ClientPropertyController::class, 'compare']);
    Route::post('/properties/{property}/share', [ClientPropertyController::class, 'share']);
    
    // Réservations
    Route::post('/reservations', [ClientReservationController::class, 'store']);
    Route::get('/reservations', [ClientReservationController::class, 'index']);
    Route::get('/reservations/{reservation}', [ClientReservationController::class, 'show']);
    Route::delete('/reservations/{reservation}', [ClientReservationController::class, 'cancel']);
    Route::post('/reservations/{reservation}/visit', [ClientReservationController::class, 'scheduleVisit']);
    
    // Paiements
    Route::post('/payments/reservation', [ClientPaymentController::class, 'payReservation']);
    Route::post('/payments/property', [ClientPaymentController::class, 'payProperty']);
    Route::get('/payments', [ClientPaymentController::class, 'index']);
    Route::get('/payments/{payment}', [ClientPaymentController::class, 'show']);
    Route::post('/payments/{payment}/check-status', [ClientPaymentController::class, 'checkStatus']);
    Route::get('/payments/{payment}/receipt', [ClientPaymentController::class, 'downloadReceipt']);
});

// Routes PROPRIÉTAIRE
Route::prefix('owner')->middleware(['auth', 'role:owner'])->group(function () {
    // Propriétés
    Route::get('/properties', [OwnerPropertyController::class, 'index']);
    Route::post('/properties', [OwnerPropertyController::class, 'store']);
    Route::put('/properties/{property}', [OwnerPropertyController::class, 'update']);
    Route::delete('/properties/{property}', [OwnerPropertyController::class, 'destroy']);
    Route::post('/properties/{property}/toggle-availability', [OwnerPropertyController::class, 'toggleAvailability']);
    Route::get('/properties/stats', [OwnerPropertyController::class, 'stats']);
    Route::post('/properties/bulk-action', [OwnerPropertyController::class, 'bulkAction']);
    
    // Réservations
    Route::get('/reservations', [OwnerReservationController::class, 'index']);
    Route::post('/reservations/{reservation}/accept', [OwnerReservationController::class, 'accept']);
    Route::post('/reservations/{reservation}/reject', [OwnerReservationController::class, 'reject']);
    Route::get('/reservations/{reservation}/visits', [OwnerReservationController::class, 'manageVisits']);
    Route::post('/reservations/visits/{visit}/accept', [OwnerReservationController::class, 'acceptVisit']);
    Route::post('/reservations/visits/{visit}/reject', [OwnerReservationController::class, 'rejectVisit']);
    Route::get('/reservations/calendar', [OwnerReservationController::class, 'calendar']);
    Route::get('/reservations/stats', [OwnerReservationController::class, 'stats']);
    Route::post('/reservations/export', [OwnerReservationController::class, 'export']);
});

// Routes ADMINISTRATEUR
Route::prefix('admin')->middleware(['auth', 'role:admin'])->group(function () {
    // Gestion des utilisateurs
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::post('/users/{user}/suspend', [UserController::class, 'suspend']);
    Route::post('/users/{user}/reactivate', [UserController::class, 'reactivate']);
    Route::post('/users/{user}/verify-identity', [UserController::class, 'verifyIdentity']);
    Route::post('/users/{user}/assign-role', [UserController::class, 'assignRole']);
    Route::get('/users/stats', [UserController::class, 'stats']);
    Route::post('/users/export', [UserController::class, 'export']);
    Route::post('/users/bulk-action', [UserController::class, 'bulkAction']);
    Route::get('/users/{user}/activity', [UserController::class, 'activityLog']);
    
    // Gestion des propriétés
    Route::get('/properties', [AdminPropertyController::class, 'index']);
    Route::post('/properties/{property}/validate', [AdminPropertyController::class, 'validate']);
    Route::put('/properties/{property}', [AdminPropertyController::class, 'update']);
    Route::delete('/properties/{property}', [AdminPropertyController::class, 'destroy']);
    Route::post('/properties/{property}/mark-fraudulent', [AdminPropertyController::class, 'markFraudulent']);
    Route::get('/properties/stats', [AdminPropertyController::class, 'stats']);
    Route::post('/properties/bulk-action', [AdminPropertyController::class, 'bulkAction']);
    Route::post('/properties/export', [AdminPropertyController::class, 'export']);
    Route::get('/properties/flagged', [AdminPropertyController::class, 'flagged']);
    
    // Gestion juridique
    Route::get('/legal/documents', [LegalController::class, 'index']);
    Route::get('/legal/documents/pending', [LegalController::class, 'pending']);
    Route::post('/legal/documents/{document}/review', [LegalController::class, 'review']);
    Route::post('/legal/documents/{document}/advice', [LegalController::class, 'provideAdvice']);
    Route::post('/legal/documents/{document}/request-additional', [LegalController::class, 'requestAdditional']);
    Route::post('/legal/documents/{document}/approve', [LegalController::class, 'finalApprove']);
    Route::get('/legal/stats', [LegalController::class, 'stats']);
    Route::get('/legal/deadlines', [LegalController::class, 'deadlines']);
    Route::post('/legal/bulk-action', [LegalController::class, 'bulkAction']);
    Route::post('/legal/export', [LegalController::class, 'export']);
});
