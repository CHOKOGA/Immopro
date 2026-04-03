<?php

use App\Http\Middleware\CheckAccountStatus;
use App\Http\Middleware\CheckUserRole;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectByRole;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api_roles.php'));
            
            Route::middleware('web')
                ->group(base_path('routes/role_check.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            VerifyCsrfToken::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Apply web middleware without Inertia for auth routes
        $middleware->group('web_without_inertia', [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        $middleware->api(append: [
            // CheckAccountStatus::class, // Désactivé pour routes publiques
        ]);

        // Appliquer CORS globalement
        $middleware->use([
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        // Alias pour les middlewares de rôle
        $middleware->alias([
            'role' => CheckUserRole::class,
            'redirect.role' => RedirectByRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
