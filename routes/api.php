<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Web Auth Routes (with web middleware for session)
Route::middleware(['web'])->group(function () {
    Route::post('/web/auth/login', [App\Http\Controllers\Auth\LoginController::class, 'authenticate']);
    Route::post('/web/auth/register', [App\Http\Controllers\Web\WebAuthController::class, 'register']);
});

// Public routes
Route::prefix('v1')->group(function () {
    // Authentication
    Route::post('/auth/register', [App\Http\Controllers\API\AuthController::class, 'register']);
    Route::post('/auth/login', [App\Http\Controllers\API\AuthController::class, 'login']);
    Route::post('/auth/refresh', [App\Http\Controllers\API\AuthController::class, 'refresh']);
    Route::post('/auth/logout', [App\Http\Controllers\API\AuthController::class, 'logout']);
    
    // Email verification
    Route::post('/auth/verify-email', [App\Http\Controllers\API\AuthController::class, 'verifyEmail']);
    Route::post('/auth/resend-verification', [App\Http\Controllers\API\AuthController::class, 'resendEmailVerification']);
    
    // Password reset
    Route::post('/auth/forgot-password', [App\Http\Controllers\API\AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [App\Http\Controllers\API\AuthController::class, 'resetPassword']);
    
    // Public property listing
    Route::get('/properties', [App\Http\Controllers\API\PropertyController::class, 'index']);
    Route::get('/properties/{id}', [App\Http\Controllers\API\PropertyController::class, 'show']);
    
    // System settings
    Route::get('/settings', [App\Http\Controllers\API\SettingsController::class, 'index']);
    Route::get('/settings/{key}', [App\Http\Controllers\API\SettingsController::class, 'show']);
});

// Protected routes
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    // Authentication
    Route::post('/auth/logout', [App\Http\Controllers\API\AuthController::class, 'logout']);
    Route::get('/auth/me', [App\Http\Controllers\API\AuthController::class, 'me']);
    Route::put('/auth/profile', [App\Http\Controllers\API\AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [App\Http\Controllers\API\AuthController::class, 'changePassword']);
    Route::post('/auth/2fa/enable', [App\Http\Controllers\API\AuthController::class, 'enableTwoFactor']);
    Route::post('/auth/2fa/disable', [App\Http\Controllers\API\AuthController::class, 'disableTwoFactor']);
    
    // Properties
    Route::post('/properties', [App\Http\Controllers\API\PropertyController::class, 'store']);
    Route::put('/properties/{id}', [App\Http\Controllers\API\PropertyController::class, 'update']);
    Route::delete('/properties/{id}', [App\Http\Controllers\API\PropertyController::class, 'destroy']);
    Route::post('/properties/{id}/toggle-availability', [App\Http\Controllers\API\PropertyController::class, 'toggleAvailability']);
    Route::post('/properties/{id}/favorite', [App\Http\Controllers\API\PropertyController::class, 'toggleFavorite']);
    Route::get('/properties/favorites', [App\Http\Controllers\API\PropertyController::class, 'favorites']);
    Route::get('/properties/stats', [App\Http\Controllers\API\PropertyController::class, 'stats']);
    
    // Reservations
    Route::get('/reservations', [App\Http\Controllers\API\ReservationController::class, 'index']);
    Route::post('/reservations', [App\Http\Controllers\API\ReservationController::class, 'store']);
    Route::get('/reservations/{id}', [App\Http\Controllers\API\ReservationController::class, 'show']);
    Route::delete('/reservations/{id}', [App\Http\Controllers\API\ReservationController::class, 'cancel']);
    Route::post('/reservations/{id}/accept', [App\Http\Controllers\API\ReservationController::class, 'accept']);
    Route::post('/reservations/{id}/reject', [App\Http\Controllers\API\ReservationController::class, 'reject']);
    Route::post('/reservations/{id}/visit', [App\Http\Controllers\API\ReservationController::class, 'scheduleVisit']);
    Route::get('/reservations/stats', [App\Http\Controllers\API\ReservationController::class, 'stats']);
    
    // Payments
    Route::get('/payments', [App\Http\Controllers\API\PaymentController::class, 'index']);
    Route::post('/payments/reservation', [App\Http\Controllers\API\PaymentController::class, 'payReservation']);
    Route::post('/payments/property', [App\Http\Controllers\API\PaymentController::class, 'payProperty']);
    Route::get('/payments/{id}', [App\Http\Controllers\API\PaymentController::class, 'show']);
    Route::post('/payments/{id}/check-status', [App\Http\Controllers\API\PaymentController::class, 'checkStatus']);
    Route::get('/payments/{id}/receipt', [App\Http\Controllers\API\PaymentController::class, 'downloadReceipt']);
    
    // Legal Documents
    Route::get('/legal-documents', [App\Http\Controllers\API\LegalDocumentController::class, 'index']);
    Route::post('/legal-documents', [App\Http\Controllers\API\LegalDocumentController::class, 'store']);
    Route::get('/legal-documents/{id}', [App\Http\Controllers\API\LegalDocumentController::class, 'show']);
    Route::put('/legal-documents/{id}', [App\Http\Controllers\API\LegalDocumentController::class, 'update']);
    Route::delete('/legal-documents/{id}', [App\Http\Controllers\API\LegalDocumentController::class, 'destroy']);
    Route::post('/legal-documents/{id}/review', [App\Http\Controllers\API\LegalDocumentController::class, 'review']);
    Route::post('/legal-documents/{id}/approve', [App\Http\Controllers\API\LegalDocumentController::class, 'approve']);
    Route::post('/legal-documents/{id}/reject', [App\Http\Controllers\API\LegalDocumentController::class, 'reject']);
    
    // Notifications
    Route::get('/notifications', [App\Http\Controllers\API\NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [App\Http\Controllers\API\NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [App\Http\Controllers\API\NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}', [App\Http\Controllers\API\NotificationController::class, 'destroy']);
    
    // Favorites
    Route::get('/favorites', [App\Http\Controllers\API\FavoriteController::class, 'index']);
    Route::post('/favorites', [App\Http\Controllers\API\FavoriteController::class, 'store']);
    Route::delete('/favorites/{id}', [App\Http\Controllers\API\FavoriteController::class, 'destroy']);
    
    // Reviews
    Route::get('/reviews', [App\Http\Controllers\API\ReviewController::class, 'index']);
    Route::post('/reviews', [App\Http\Controllers\API\ReviewController::class, 'store']);
    Route::put('/reviews/{id}', [App\Http\Controllers\API\ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [App\Http\Controllers\API\ReviewController::class, 'destroy']);
    
    // Messages
    Route::get('/messages', [App\Http\Controllers\API\MessageController::class, 'index']);
    Route::post('/messages', [App\Http\Controllers\API\MessageController::class, 'store']);
    Route::get('/messages/{id}', [App\Http\Controllers\API\MessageController::class, 'show']);
    Route::put('/messages/{id}/read', [App\Http\Controllers\API\MessageController::class, 'markAsRead']);
    Route::delete('/messages/{id}', [App\Http\Controllers\API\MessageController::class, 'destroy']);
    
    // Search
    Route::get('/search/properties', [App\Http\Controllers\API\SearchController::class, 'properties']);
    Route::get('/search/users', [App\Http\Controllers\API\SearchController::class, 'users']);
    Route::get('/search/suggestions', [App\Http\Controllers\API\SearchController::class, 'suggestions']);
    
    // Analytics
    Route::get('/analytics/dashboard', [App\Http\Controllers\API\AnalyticsController::class, 'dashboard']);
    Route::get('/analytics/properties', [App\Http\Controllers\API\AnalyticsController::class, 'properties']);
    Route::get('/analytics/revenue', [App\Http\Controllers\API\AnalyticsController::class, 'revenue']);
    Route::get('/analytics/users', [App\Http\Controllers\API\AnalyticsController::class, 'users']);
    
    // File Upload
    Route::post('/upload/images', [App\Http\Controllers\API\UploadController::class, 'uploadImages']);
    Route::post('/upload/documents', [App\Http\Controllers\API\UploadController::class, 'uploadDocuments']);
    Route::delete('/upload/{id}', [App\Http\Controllers\API\UploadController::class, 'delete']);
    
    // Webhooks
    Route::post('/webhooks/payment', [App\Http\Controllers\API\WebhookController::class, 'payment']);
    Route::post('/webhooks/email', [App\Http\Controllers\API\WebhookController::class, 'email']);
    Route::post('/webhooks/sms', [App\Http\Controllers\API\WebhookController::class, 'sms']);
});

// Claude AI Chat routes
Route::prefix('v1/ai')->middleware(['web', 'auth'])->group(function () {
    Route::post('chat', [App\Http\Controllers\Api\V1\ChatController::class, 'chat'])
         ->middleware('throttle:30,1')
         ->name('ai.chat');
    Route::post('quick-answer', [App\Http\Controllers\Api\V1\ChatController::class, 'quickAnswer'])
         ->middleware('throttle:10,1')
         ->name('ai.quick-answer');
});

// Route de test API sans auth
Route::post('test-chat-simple', [App\Http\Controllers\TestChatController::class, 'test']);

// Admin routes
Route::middleware(['auth:sanctum', 'role:admin,super_admin'])->prefix('v1/admin')->group(function () {
    // User Management
    Route::get('/users', [App\Http\Controllers\API\Admin\UserController::class, 'index']);
    Route::post('/users', [App\Http\Controllers\API\Admin\UserController::class, 'store']);
    Route::get('/users/{id}', [App\Http\Controllers\API\Admin\UserController::class, 'show']);
    Route::put('/users/{id}', [App\Http\Controllers\API\Admin\UserController::class, 'update']);
    Route::delete('/users/{id}', [App\Http\Controllers\API\Admin\UserController::class, 'destroy']);
    Route::post('/users/{id}/suspend', [App\Http\Controllers\API\Admin\UserController::class, 'suspend']);
    Route::post('/users/{id}/reactivate', [App\Http\Controllers\API\Admin\UserController::class, 'reactivate']);
    Route::post('/users/{id}/verify-identity', [App\Http\Controllers\API\Admin\UserController::class, 'verifyIdentity']);
    Route::post('/users/{id}/assign-role', [App\Http\Controllers\API\Admin\UserController::class, 'assignRole']);
    Route::get('/users/stats', [App\Http\Controllers\API\Admin\UserController::class, 'stats']);
    Route::post('/users/export', [App\Http\Controllers\API\Admin\UserController::class, 'export']);
    Route::post('/users/bulk-action', [App\Http\Controllers\API\Admin\UserController::class, 'bulkAction']);
    
    // Property Management
    Route::get('/properties', [App\Http\Controllers\API\Admin\PropertyController::class, 'index']);
    Route::get('/properties/{id}', [App\Http\Controllers\API\Admin\PropertyController::class, 'show']);
    Route::put('/properties/{id}', [App\Http\Controllers\API\Admin\PropertyController::class, 'update']);
    Route::delete('/properties/{id}', [App\Http\Controllers\API\Admin\PropertyController::class, 'destroy']);
    Route::post('/properties/{id}/validate', [App\Http\Controllers\API\Admin\PropertyController::class, 'validate']);
    Route::post('/properties/{id}/mark-fraudulent', [App\Http\Controllers\API\Admin\PropertyController::class, 'markFraudulent']);
    Route::get('/properties/stats', [App\Http\Controllers\API\Admin\PropertyController::class, 'stats']);
    Route::post('/properties/bulk-action', [App\Http\Controllers\API\Admin\PropertyController::class, 'bulkAction']);
    Route::post('/properties/export', [App\Http\Controllers\API\Admin\PropertyController::class, 'export']);
    Route::get('/properties/flagged', [App\Http\Controllers\API\Admin\PropertyController::class, 'flagged']);
    
    // Legal Management
    Route::get('/legal/documents', [App\Http\Controllers\API\Admin\LegalController::class, 'index']);
    Route::get('/legal/documents/pending', [App\Http\Controllers\API\Admin\LegalController::class, 'pending']);
    Route::get('/legal/documents/{id}', [App\Http\Controllers\API\Admin\LegalController::class, 'show']);
    Route::post('/legal/documents/{id}/review', [App\Http\Controllers\API\Admin\LegalController::class, 'review']);
    Route::post('/legal/documents/{id}/approve', [App\Http\Controllers\API\Admin\LegalController::class, 'approve']);
    Route::post('/legal/documents/{id}/reject', [App\Http\Controllers\API\Admin\LegalController::class, 'reject']);
    Route::get('/legal/stats', [App\Http\Controllers\API\Admin\LegalController::class, 'stats']);
    Route::get('/legal/deadlines', [App\Http\Controllers\API\Admin\LegalController::class, 'deadlines']);
    Route::post('/legal/bulk-action', [App\Http\Controllers\API\Admin\LegalController::class, 'bulkAction']);
    Route::post('/legal/export', [App\Http\Controllers\API\Admin\LegalController::class, 'export']);
    
    // Reservation Management
    Route::get('/reservations', [App\Http\Controllers\API\Admin\ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [App\Http\Controllers\API\Admin\ReservationController::class, 'show']);
    Route::post('/reservations/{id}/cancel', [App\Http\Controllers\API\Admin\ReservationController::class, 'cancel']);
    Route::get('/reservations/stats', [App\Http\Controllers\API\Admin\ReservationController::class, 'stats']);
    
    // Payment Management
    Route::get('/payments', [App\Http\Controllers\API\Admin\PaymentController::class, 'index']);
    Route::get('/payments/{id}', [App\Http\Controllers\API\Admin\PaymentController::class, 'show']);
    Route::post('/payments/{id}/verify', [App\Http\Controllers\API\Admin\PaymentController::class, 'verify']);
    Route::post('/payments/{id}/refund', [App\Http\Controllers\API\Admin\PaymentController::class, 'refund']);
    Route::get('/payments/stats', [App\Http\Controllers\API\Admin\PaymentController::class, 'stats']);
    
    // System Settings
    Route::get('/settings', [App\Http\Controllers\API\Admin\SettingsController::class, 'index']);
    Route::put('/settings/{key}', [App\Http\Controllers\API\Admin\SettingsController::class, 'update']);
    Route::post('/settings/bulk-update', [App\Http\Controllers\API\Admin\SettingsController::class, 'bulkUpdate']);
    
    // Analytics & Reports
    Route::get('/analytics/dashboard', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'dashboard']);
    Route::get('/analytics/users', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'users']);
    Route::get('/analytics/properties', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'properties']);
    Route::get('/analytics/revenue', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'revenue']);
    Route::get('/analytics/reservations', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'reservations']);
    Route::get('/analytics/payments', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'payments']);
    Route::post('/analytics/export', [App\Http\Controllers\API\Admin\AnalyticsController::class, 'export']);
    
    // Audit Logs
    Route::get('/audit-logs', [App\Http\Controllers\API\Admin\AuditController::class, 'index']);
    Route::get('/audit-logs/{id}', [App\Http\Controllers\API\Admin\AuditController::class, 'show']);
    Route::post('/audit-logs/export', [App\Http\Controllers\API\Admin\AuditController::class, 'export']);
    
    // System Health
    Route::get('/health', [App\Http\Controllers\API\Admin\HealthController::class, 'index']);
    Route::get('/health/database', [App\Http\Controllers\API\Admin\HealthController::class, 'database']);
    Route::get('/health/cache', [App\Http\Controllers\API\Admin\HealthController::class, 'cache']);
    Route::get('/health/queue', [App\Http\Controllers\API\Admin\HealthController::class, 'queue']);
    Route::get('/health/storage', [App\Http\Controllers\API\Admin\HealthController::class, 'storage']);
});

// Legal Advisor routes
Route::middleware(['auth:sanctum', 'role:legal_advisor'])->prefix('v1/legal')->group(function () {
    Route::get('/documents', [App\Http\Controllers\API\Legal\DocumentController::class, 'index']);
    Route::get('/documents/{id}', [App\Http\Controllers\API\Legal\DocumentController::class, 'show']);
    Route::post('/documents/{id}/review', [App\Http\Controllers\API\Legal\DocumentController::class, 'review']);
    Route::post('/documents/{id}/approve', [App\Http\Controllers\API\Legal\DocumentController::class, 'approve']);
    Route::post('/documents/{id}/reject', [App\Http\Controllers\API\Legal\DocumentController::class, 'reject']);
    Route::post('/documents/{id}/request-additional', [App\Http\Controllers\API\Legal\DocumentController::class, 'requestAdditional']);
    Route::get('/documents/pending', [App\Http\Controllers\API\Legal\DocumentController::class, 'pending']);
    Route::get('/documents/deadlines', [App\Http\Controllers\API\Legal\DocumentController::class, 'deadlines']);
    Route::get('/stats', [App\Http\Controllers\API\Legal\DocumentController::class, 'stats']);
});

// Owner routes
Route::middleware(['auth:sanctum', 'role:owner'])->prefix('v1/owner')->group(function () {
    Route::get('/properties', [App\Http\Controllers\API\Owner\PropertyController::class, 'index']);
    Route::post('/properties', [App\Http\Controllers\API\Owner\PropertyController::class, 'store']);
    Route::put('/properties/{id}', [App\Http\Controllers\API\Owner\PropertyController::class, 'update']);
    Route::delete('/properties/{id}', [App\Http\Controllers\API\Owner\PropertyController::class, 'destroy']);
    Route::post('/properties/{id}/toggle-availability', [App\Http\Controllers\API\Owner\PropertyController::class, 'toggleAvailability']);
    Route::get('/properties/stats', [App\Http\Controllers\API\Owner\PropertyController::class, 'stats']);
    Route::post('/properties/bulk-action', [App\Http\Controllers\API\Owner\PropertyController::class, 'bulkAction']);
    
    Route::get('/reservations', [App\Http\Controllers\API\Owner\ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [App\Http\Controllers\API\Owner\ReservationController::class, 'show']);
    Route::post('/reservations/{id}/accept', [App\Http\Controllers\API\Owner\ReservationController::class, 'accept']);
    Route::post('/reservations/{id}/reject', [App\Http\Controllers\API\Owner\ReservationController::class, 'reject']);
    Route::get('/reservations/{id}/visits', [App\Http\Controllers\API\Owner\ReservationController::class, 'manageVisits']);
    Route::post('/reservations/visits/{visitId}/accept', [App\Http\Controllers\API\Owner\ReservationController::class, 'acceptVisit']);
    Route::post('/reservations/visits/{visitId}/reject', [App\Http\Controllers\API\Owner\ReservationController::class, 'rejectVisit']);
    Route::get('/reservations/calendar', [App\Http\Controllers\API\Owner\ReservationController::class, 'calendar']);
    Route::get('/reservations/stats', [App\Http\Controllers\API\Owner\ReservationController::class, 'stats']);
    Route::post('/reservations/export', [App\Http\Controllers\API\Owner\ReservationController::class, 'export']);
});

// Client routes
Route::middleware(['auth:sanctum', 'role:client'])->prefix('v1/client')->group(function () {
    Route::get('/properties', [App\Http\Controllers\API\Client\PropertyController::class, 'index']);
    Route::get('/properties/{id}', [App\Http\Controllers\API\Client\PropertyController::class, 'show']);
    Route::post('/properties/{id}/favorite', [App\Http\Controllers\API\Client\PropertyController::class, 'toggleFavorite']);
    Route::post('/properties/compare', [App\Http\Controllers\API\Client\PropertyController::class, 'compare']);
    Route::post('/properties/{id}/share', [App\Http\Controllers\API\Client\PropertyController::class, 'share']);
    Route::get('/properties/similar/{id}', [App\Http\Controllers\API\Client\PropertyController::class, 'getSimilarProperties']);
    
    Route::get('/reservations', [App\Http\Controllers\API\Client\ReservationController::class, 'index']);
    Route::post('/reservations', [App\Http\Controllers\API\Client\ReservationController::class, 'store']);
    Route::get('/reservations/{id}', [App\Http\Controllers\API\Client\ReservationController::class, 'show']);
    Route::delete('/reservations/{id}', [App\Http\Controllers\API\Client\ReservationController::class, 'cancel']);
    Route::post('/reservations/{id}/visit', [App\Http\Controllers\API\Client\ReservationController::class, 'scheduleVisit']);
    
    Route::get('/payments', [App\Http\Controllers\API\Client\PaymentController::class, 'index']);
    Route::post('/payments/reservation', [App\Http\Controllers\API\Client\PaymentController::class, 'payReservation']);
    Route::post('/payments/property', [App\Http\Controllers\API\Client\PaymentController::class, 'payProperty']);
    Route::get('/payments/{id}', [App\Http\Controllers\API\Client\PaymentController::class, 'show']);
    Route::post('/payments/{id}/check-status', [App\Http\Controllers\API\Client\PaymentController::class, 'checkStatus']);
    Route::get('/payments/{id}/receipt', [App\Http\Controllers\API\Client\PaymentController::class, 'downloadReceipt']);
    
    Route::get('/favorites', [App\Http\Controllers\API\Client\FavoriteController::class, 'index']);
    Route::post('/favorites', [App\Http\Controllers\API\Client\FavoriteController::class, 'store']);
    Route::delete('/favorites/{id}', [App\Http\Controllers\API\Client\FavoriteController::class, 'destroy']);
    
    Route::get('/search-history', [App\Http\Controllers\API\Client\SearchController::class, 'history']);
    Route::post('/search-history', [App\Http\Controllers\API\Client\SearchController::class, 'save']);
    Route::delete('/search-history/{id}', [App\Http\Controllers\API\Client\SearchController::class, 'delete']);
    
    Route::get('/analytics', [App\Http\Controllers\API\Client\AnalyticsController::class, 'dashboard']);
});
