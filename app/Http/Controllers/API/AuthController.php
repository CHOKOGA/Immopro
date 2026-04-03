<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Payment;
use App\Models\LegalDocument;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20|unique:users,phone',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:client,owner,legal_advisor',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'accept_terms' => 'required|accepted',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'password_hash' => Hash::make($request->password),
                'password_confirmation' => $request->password_confirmation,
                'role' => $request->role,
                'is_active' => true,
                'is_verified' => false,
                'kyc_status' => 'pending',
                'subscription_tier' => 'free',
                'preferred_language' => 'fr',
                'timezone' => 'Africa/Douala',
                'notification_preferences' => [
                    'email' => true,
                    'sms' => false,
                    'push' => true,
                ],
                'privacy_settings' => [
                    'profile_visibility' => 'public',
                    'contact_sharing' => 'verified_users',
                ],
            ]);

            // Send email verification
            $user->sendEmailVerification();

            // Create welcome notification
            $user->notifications()->create([
                'type' => 'system_alert',
                'title' => 'Bienvenue sur ImmoPro !',
                'content' => 'Votre compte a été créé avec succès. Vérifiez votre email pour activer votre compte.',
                'data' => [
                    'action' => 'verify_email',
                    'user_id' => $user->id,
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Compte créé avec succès',
                'data' => [
                    'user' => $user->fresh(),
                    'token' => $user->createToken('auth_token')->plainTextToken,
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Login user and create token
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
            'remember_me' => 'boolean',
            'device_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user || !$user->verifyPassword($request->password)) {
                // Record failed attempt if user exists
                if ($user) {
                    $user->recordFailedLogin();
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                    'error' => 'email_or_password_invalid',
                ], 401);
            }

            if (!$user->canAttemptLogin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Account locked',
                    'error' => 'account_locked',
                    'locked_until' => $user->locked_until,
                ], 423);
            }

            if (!$user->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Account is not active',
                    'error' => 'account_inactive',
                ], 403);
            }

            // Record successful login
            $user->recordSuccessfulLogin($request->ip());

            // Create web session instead of API token
            Auth::login($user, $request->remember_me ?? false);

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => $user->fresh(),
                    'redirect' => '/dashboard',
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Login failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Logout user (revoke token)
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Logout successful',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user()->fresh();

            // Load additional data based on role
            switch ($user->role) {
                case 'owner':
                    $user->load(['properties', 'properties.images', 'properties.reservations']);
                    $user->stats = $this->getOwnerStats($user);
                    break;
                case 'client':
                    $user->load(['favorites', 'reservations', 'payments']);
                    $user->stats = $this->getClientStats($user);
                    break;
                case 'legal_advisor':
                    $user->load(['reviewedDocuments', 'auditLogs']);
                    $user->stats = $this->getLegalAdvisorStats($user);
                    break;
                case 'admin':
                case 'super_admin':
                    $user->stats = $this->getAdminStats();
                    break;
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get user data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Refresh token
     */
    public function refresh(Request $request): JsonResponse
    {
        try {
            $token = $request->user()->currentAccessToken();
            
            // Revoke current token and create new one
            $token->delete();
            $newToken = $request->user()->createToken('auth_token');

            return response()->json([
                'success' => true,
                'message' => 'Token refreshed successfully',
                'data' => [
                    'token' => $newToken->plainTextToken,
                    'expires_at' => $newToken->accessToken->expires_at,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token refresh failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $request->user()->id,
            'bio' => 'nullable|string|max:1000',
            'company_name' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'preferred_language' => 'in:fr,en',
            'timezone' => 'string|max:50',
            'notification_preferences' => 'array',
            'privacy_settings' => 'array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();
            $user->update($request->only([
                'first_name',
                'last_name',
                'phone',
                'bio',
                'company_name',
                'tax_id',
                'preferred_language',
                'timezone',
                'notification_preferences',
                'privacy_settings',
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'user' => $user->fresh(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Profile update failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();

            if (!$user->verifyPassword($request->current_password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect',
                ], 422);
            }

            $user->password_hash = $request->password;
            $user->save();

            // Revoke all tokens except current one
            $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Password change failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify email
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();

            if (!$user->verifyEmail($request->token)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired token',
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Email verified successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Email verification failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Resend email verification
     */
    public function resendEmailVerification(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if ($user->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is already verified',
                ], 422);
            }

            $user->sendEmailVerification();

            return response()->json([
                'success' => true,
                'message' => 'Verification email sent',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification email',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enable 2FA
     */
    public function enableTwoFactor(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if ($user->two_factor_enabled) {
                return response()->json([
                    'success' => false,
                    'message' => '2FA is already enabled',
                ], 422);
            }

            $secret = $user->generateTwoFactorSecret();
            $user->enableTwoFactor();

            // Generate QR code URL (you'll need to implement this)
            $qrCodeUrl = $this->generateTwoFactorQrCode($user->email, $secret);

            return response()->json([
                'success' => true,
                'message' => '2FA enabled successfully',
                'data' => [
                    'secret' => $secret,
                    'backup_codes' => $user->two_factor_backup_codes,
                    'qr_code_url' => $qrCodeUrl,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to enable 2FA',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Disable 2FA
     */
    public function disableTwoFactor(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $user->disableTwoFactor();

            return response()->json([
                'success' => true,
                'message' => '2FA disabled successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to disable 2FA',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ==================== PRIVATE METHODS ====================

    private function getOwnerStats(User $user): array
    {
        $properties = $user->properties();
        $reservations = Reservation::whereHas('property', fn($q) => $q->where('owner_id', $user->id));

        return [
            'total_properties' => $properties->count(),
            'active_properties' => $properties->where('is_active', true)->count(),
            'total_reservations' => $reservations->count(),
            'active_reservations' => $reservations->where('status', 'active')->count(),
            'total_revenue' => Payment::whereHas('reservation', fn($q) => $q->whereHas('property', fn($q) => $q->where('owner_id', $user->id)))->where('status', 'completed')->sum('amount'),
            'published_properties' => $properties->where('status', 'published')->count(),
        ];
    }

    private function getClientStats(User $user): array
    {
        return [
            'total_reservations' => $user->reservations()->count(),
            'active_reservations' => $user->reservations()->where('status', 'active')->count(),
            'total_payments' => $user->payments()->count(),
            'total_spent' => $user->payments()->where('status', 'completed')->sum('amount'),
            'favorites_count' => $user->favorites()->count(),
            'views_count' => $this->getUserPropertyViews($user),
        ];
    }

    private function getLegalAdvisorStats(User $user): array
    {
        $documents = LegalDocument::where('legal_reviewer_id', $user->id);

        return [
            'total_documents' => $documents->count(),
            'pending_review' => $documents->where('legal_review_status', 'pending')->count(),
            'completed_review' => $documents->where('legal_review_status', 'approved')->count(),
            'rejected_review' => $documents->where('legal_review_status', 'rejected')->count(),
            'avg_review_time' => $this->getAverageReviewTime($user),
        ];
    }

    private function getAdminStats(): array
    {
        return [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_properties' => Property::count(),
            'active_properties' => Property::where('is_active', true)->count(),
            'total_reservations' => Reservation::count(),
            'total_revenue' => Payment::where('status', 'completed')->sum('amount'),
            'pending_documents' => LegalDocument::where('status', 'pending')->count(),
        ];
    }

    private function getUserPropertyViews(User $user): int
    {
        return Property::whereHas('favorites', fn($q) => $q->where('user_id', $user->id))
            ->sum('views_count');
    }

    private function getAverageReviewTime(User $user): float
    {
        $documents = LegalDocument::where('legal_reviewer_id', $user->id)
            ->whereNotNull('reviewed_at')
            ->whereNotNull('uploaded_at')
            ->get();

        if ($documents->isEmpty()) {
            return 0;
        }

        $totalMinutes = $documents->sum(function ($doc) {
            return $doc->uploaded_at->diffInMinutes($doc->reviewed_at);
        });

        return round($totalMinutes / $documents->count(), 2);
    }

    private function generateTwoFactorQrCode(string $email, string $secret): string
    {
        // Implement Google Authenticator QR code generation
        // You'll need to install a package like "pragmarx/google2fa-laravel"
        $appName = config('app.name');
        $qrCodeUrl = "otpauth://totp/{$appName}?secret={$secret}&issuer={$appName}&email={$email}";
        
        return $qrCodeUrl;
    }
}
