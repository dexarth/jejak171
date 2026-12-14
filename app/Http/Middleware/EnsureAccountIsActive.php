<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out an account an administrator has deactivated, on its very next request.
 * Covers every login method (password, passkey) because it checks the session, not the login.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->deactivated_at !== null) {
            Auth::guard()->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akaun ini telah dinyahaktifkan. Sila hubungi pentadbir.',
            ]);
        }

        return $next($request);
    }
}
