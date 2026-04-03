<?php

namespace App\Http\Controllers\API\Admin;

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
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Afficher tous les utilisateurs
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();
        
        // Filtres
        if ($request->role) {
            $query->where('role', $request->role);
        }
        if ($request->status) {
            $query->where('is_active', $request->status === 'active');
        }
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('first_name', 'like', '%' . $request->search . '%')
                  ->orWhere('last_name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $users = $query->with(['properties', 'reservations'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'users' => $users
        ]);
    }

    /**
     * Créer un utilisateur
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:client,owner,admin',
            'phone_number' => 'nullable|string',
            'is_active' => 'boolean',
            'password' => 'required|string|min:8'
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'role' => $request->role,
            'phone_number' => $request->phone_number,
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($request->password),
            'email_verified_at' => now() // Auto-vérifier pour les comptes créés par admin
        ]);

        return response()->json([
            'message' => 'Utilisateur créé avec succès',
            'user' => $user
        ]);
    }

    /**
     * Mettre à jour un utilisateur
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:client,owner,admin',
            'phone_number' => 'nullable|string',
            'is_active' => 'boolean',
            'password' => 'nullable|string|min:8'
        ]);

        $updateData = [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'role' => $request->role,
            'phone_number' => $request->phone_number,
            'is_active' => $request->boolean('is_active')
        ];

        if ($request->password) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès',
            'user' => $user
        ]);
    }

    /**
     * Supprimer un utilisateur
     */
    public function destroy(User $user): JsonResponse
    {
        // Vérifier si l'utilisateur a des propriétés ou réservations actives
        if ($user->properties()->exists()) {
            return response()->json([
                'error' => 'Impossible de supprimer un utilisateur avec des propriétés'
            ], 400);
        }

        if ($user->reservations()->where('status', 'active')->exists()) {
            return response()->json([
                'error' => 'Impossible de supprimer un utilisateur avec des réservations actives'
            ], 400);
        }

        $user->delete();

        return response()->json([
            'message' => 'Utilisateur supprimé avec succès'
        ]);
    }

    /**
     * Suspendre un utilisateur
     */
    public function suspend(User $user): JsonResponse
    {
        $user->update(['is_active' => false]);

        return response()->json([
            'message' => 'Utilisateur suspendu avec succès',
            'user' => $user
        ]);
    }

    /**
     * Réactiver un utilisateur
     */
    public function reactivate(User $user): JsonResponse
    {
        $user->update(['is_active' => true]);

        return response()->json([
            'message' => 'Utilisateur réactivé avec succès',
            'user' => $user
        ]);
    }

    /**
     * Vérifier l'identité d'un utilisateur
     */
    public function verifyIdentity(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'verification_status' => 'required|in:verified,rejected',
            'rejection_reason' => 'required_if:verification_status,rejected|string|max:500'
        ]);

        $user->update([
            'kyc_status' => $request->verification_status,
            'kyc_verified_at' => $request->verification_status === 'verified' ? now() : null,
            'kyc_rejection_reason' => $request->rejection_reason
        ]);

        return response()->json([
            'message' => 'Identité vérifiée avec succès',
            'user' => $user
        ]);
    }

    /**
     * Attribuer un rôle
     */
    public function assignRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|in:client,owner,admin'
        ]);

        $user->update(['role' => $request->role]);

        return response()->json([
            'message' => 'Rôle attribué avec succès',
            'user' => $user
        ]);
    }

    /**
     * Obtenir les statistiques des utilisateurs
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'clients' => User::where('role', 'client')->count(),
            'owners' => User::where('role', 'owner')->count(),
            'admins' => User::where('role', 'admin')->count(),
            'verified_users' => User::where('kyc_status', 'verified')->count(),
            'pending_verification' => User::where('kyc_status', 'pending')->count(),
            'rejected_verification' => User::where('kyc_status', 'rejected')->count(),
            'new_this_month' => User::whereMonth('created_at', date('m'))->count()
        ];

        return response()->json([
            'stats' => $stats
        ]);
    }

    /**
     * Exporter les utilisateurs
     */
    public function export(Request $request): JsonResponse
    {
        $format = $request->input('format', 'csv');
        $role = $request->input('role');
        
        $query = User::query();
        
        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->get();

        // Logique d'exportation à implémenter
        return response()->json([
            'message' => 'Exportation en cours de développement',
            'format' => $format,
            'count' => $users->count()
        ]);
    }

    /**
     * Actions en masse
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'user_ids' => 'required|array',
            'action' => 'required|in:suspend,reactivate,delete,verify,reject',
            'user_ids.*' => 'exists:users,id'
        ]);

        $userIds = $request->user_ids;
        $action = $request->action;

        switch ($action) {
            case 'suspend':
                User::whereIn('id', $userIds)->update(['is_active' => false]);
                $message = 'Utilisateurs suspendus avec succès';
                break;
            case 'reactivate':
                User::whereIn('id', $userIds)->update(['is_active' => true]);
                $message = 'Utilisateurs réactivés avec succès';
                break;
            case 'delete':
                // Vérifier qu'aucun utilisateur n'a de propriétés ou réservations actives
                $hasActiveData = User::whereIn('id', $userIds)
                    ->whereHas('properties')
                    ->orWhereHas('reservations', function($query) {
                        $query->where('status', 'active');
                    })
                    ->exists();
                
                if ($hasActiveData) {
                    return response()->json([
                        'error' => 'Impossible de supprimer des utilisateurs avec des propriétés ou réservations actives'
                    ], 400);
                }
                
                User::whereIn('id', $userIds)->delete();
                $message = 'Utilisateurs supprimés avec succès';
                break;
            case 'verify':
                User::whereIn('id', $userIds)->update([
                    'kyc_status' => 'verified',
                    'kyc_verified_at' => now()
                ]);
                $message = 'Utilisateurs vérifiés avec succès';
                break;
            case 'reject':
                User::whereIn('id', $userIds)->update([
                    'kyc_status' => 'rejected',
                    'kyc_verified_at' => null
                ]);
                $message = 'Vérification des utilisateurs rejetée';
                break;
        }

        return response()->json([
            'message' => $message,
            'affected_users' => count($userIds)
        ]);
    }

    /**
     * Obtenir l'historique d'activité d'un utilisateur
     */
    public function activityLog(User $user): JsonResponse
    {
        // Implémentation du log d'activité à faire
        return response()->json([
            'message' => 'Historique d\'activité en cours de développement',
            'user' => $user
        ]);
    }
}
