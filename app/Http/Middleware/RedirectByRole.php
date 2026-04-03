<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectByRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        // Si c'est une redirection vers le dashboard après connexion
        if ($request->is('dashboard') && $request->user()) {
            $user = $request->user();
            $redirectRoutes = [
                'client' => '/client/dashboard',
                'owner' => '/owner/dashboard',
                'admin' => '/admin/dashboard'
            ];
            
            $targetRoute = $redirectRoutes[$user->role] ?? '/dashboard';
            
            if ($targetRoute !== '/dashboard') {
                return redirect($targetRoute);
            }
        }
        
        return $response;
    }
}
