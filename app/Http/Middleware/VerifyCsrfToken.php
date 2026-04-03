<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    protected function handleTokenMismatch($request, $next)
    {
        if ($request->header('X-Inertia')) {
            return redirect()->back()->withErrors([
                'csrf' => 'CSRF token mismatch. Please refresh the page and try again.'
            ]);
        }

        return parent::handleTokenMismatch($request, $next);
    }
}
