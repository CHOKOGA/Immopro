<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class VercelServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Configuration pour Vercel
        if (app()->environment('production')) {
            config([
                'app.url' => env('APP_URL', 'https://immopro237.vercel.app'),
                'session.driver' => 'cookie',
                'session.secure' => true,
                'session.same_site' => 'none',
                'cache.default' => 'redis',
                'queue.default' => 'redis',
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pour éviter les problèmes de migration sur Vercel
        Schema::defaultStringLength(191);
    }
}
