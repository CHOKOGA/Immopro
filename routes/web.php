<?php

use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// Route simple pour tester le frontend sans Inertia
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::inertia('/app', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('app');

// Routes publiques
Route::get('/login', function () {
    return view('auth.login-clean');
})->name('login');

Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'authenticate'])
    ->middleware('web_without_inertia');

// Route de connexion admin dédiée
Route::get('/admin/login', function () {
    return inertia('admin/login');
})->name('admin.login');

Route::post('/admin/login', [App\Http\Controllers\Auth\LoginController::class, 'authenticate']);

Route::get('/register', function () {
    return view('auth.register-improved');
})->name('register');

Route::post('/register', [App\Http\Controllers\Web\WebAuthController::class, 'register'])
    ->middleware('web_without_inertia');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$user) {
            return redirect()->route('login');
        }
        
        // Rediriger selon le rôle
        switch ($user->role) {
            case 'client':
                return redirect()->route('client.dashboard');
            case 'owner':
                return redirect()->route('owner.dashboard');
            case 'admin':
                return redirect()->route('admin.dashboard');
            case 'legal_advisor':
                return redirect()->route('legal.dashboard');
            default:
                // Rediriger vers analytics si rôle non reconnu
                return redirect()->route('analytics');
        }
    })->name('dashboard');
    
    // Routes des modules
    Route::inertia('properties', 'properties')->name('properties.index');
    Route::inertia('documents', 'documents')->name('documents');
    Route::inertia('reservations', 'reservations')->name('reservations');
    Route::inertia('payments', 'payments')->name('payments');
    
    // Routes admin supplémentaires
    Route::inertia('clients', 'clients')->name('clients.index');
    Route::inertia('users', 'users')->name('users.index');
    
    // Routes profil et paramètres
    Route::inertia('/profile', 'profile')->name('profile');
    
    Route::get('/settings', function () {
        return view('settings');
    })->name('settings');
    
    // Routes par rôle
    Route::middleware('role:client')->prefix('client')->group(function () {
        Route::inertia('dashboard', 'client/dashboard')->name('client.dashboard');
    });
    
    Route::middleware('role:owner')->prefix('owner')->group(function () {
        Route::inertia('dashboard', 'owner/dashboard')->name('owner.dashboard');
        Route::inertia('properties/create', 'owner/create-property')->name('properties.create');
        Route::get('properties', [PropertyController::class, 'index'])->name('properties.index');
        Route::get('properties/{property}', [PropertyController::class, 'show'])->name('properties.show');
        Route::post('properties', [PropertyController::class, 'store'])->name('properties.store');
        Route::put('properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
        Route::delete('properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');
        Route::post('properties/{property}/toggle-availability', [PropertyController::class, 'toggleAvailability'])->name('properties.toggle-availability');
        Route::post('properties/{property}/mark-sold', [PropertyController::class, 'markAsSold'])->name('properties.mark-sold');
        Route::post('properties/{property}/archive', [PropertyController::class, 'archive'])->name('properties.archive');
    });
    
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::inertia('dashboard', 'admin/dashboard')->name('admin.dashboard');
        Route::inertia('settings', 'admin/settings')->name('admin.settings');
    });
    
    // Routes pour conseiller juridique
    Route::middleware('role:legal')->prefix('legal')->group(function () {
        Route::inertia('dashboard', 'legal/dashboard')->name('legal.dashboard');
    });
    
    // Routes analytics
    Route::inertia('/analytics', 'analytics')->name('analytics');
    
    // Claude AI Chat routes (web)
    Route::middleware(['auth', 'throttle:30,1'])->prefix('chat')->group(function () {
        Route::post('/send', [App\Http\Controllers\Api\V1\ChatController::class, 'chat']);
        Route::post('/quick-answer', [App\Http\Controllers\Api\V1\ChatController::class, 'quickAnswer']);
    });
    
    // Route de test pour Claude (sans auth)
    Route::post('/test-chat', [App\Http\Controllers\Api\V1\ChatController::class, 'quickAnswer']);
    Route::post('/simple-test', [App\Http\Controllers\TestChatController::class, 'test']);
});

require __DIR__.'/settings.php';
require __DIR__.'/ai-direct.php';
