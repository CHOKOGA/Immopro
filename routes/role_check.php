<?php

use Illuminate\Support\Facades\Route;

// Middleware de vérification de rôle
Route::middleware('role')->group(function () {
    Route::get('/check-role/{role}', function ($role) {
        $user = auth()->user();
        
        if (!$user) {
            return response()->json(['error' => 'Non authentifié'], 401);
        }
        
        return response()->json([
            'has_role' => $user->role === $role,
            'user_role' => $user->role
        ]);
    });
});

// Middleware de vérification de permissions
Route::middleware('permission')->group(function () {
    Route::get('/can/{permission}', function ($permission) {
        $user = auth()->user();
        
        if (!$user) {
            return response()->json(['error' => 'Non authentifié'], 401);
        }
        
        return response()->json([
            'can' => $user->can($permission),
            'user_role' => $user->role
        ]);
    });
});

// Routes de redirection selon le rôle
Route::get('/redirect-by-role', function () {
    $user = auth()->user();
    
    if (!$user) {
        return response()->json(['error' => 'Non authentifié'], 401);
    }
    
    $redirectRoutes = [
        'client' => '/client/dashboard',
        'owner' => '/owner/dashboard',
        'admin' => '/admin/dashboard'
    ];
    
    return response()->json([
        'redirect_to' => $redirectRoutes[$user->role] ?? '/dashboard',
        'role' => $user->role
    ]);
});
