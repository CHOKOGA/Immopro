<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    /**
     * Handle an authentication attempt.
     */
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            
            // Rediriger selon le rôle
            $user = Auth::user();
            $redirectUrl = '/dashboard';
            
            if ($user) {
                switch ($user->role) {
                    case 'client':
                        $redirectUrl = '/client/dashboard';
                        break;
                    case 'owner':
                        $redirectUrl = '/owner/dashboard';
                        break;
                    case 'admin':
                        $redirectUrl = '/admin/dashboard';
                        break;
                    case 'legal_advisor':
                        $redirectUrl = '/legal/dashboard';
                        break;
                }
            }
            
            return Inertia::location($redirectUrl);
        }

        return back()->withErrors([
            'email' => 'Email ou mot de passe incorrect',
        ]);
    }
}
