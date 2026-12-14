<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admins and Officers (in any workspace they belong to) must have two-factor authentication
 * confirmed before they can use the app. Until then they are sent to the security settings page.
 * Put this on every route group that holds app pages. Leave it off the security settings and
 * Fortify's two-factor routes, or they could never turn it on.
 */
class RequireTwoFactorForPrivilegedRoles
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->mustUseTwoFactor() && ! $user->hasEnabledTwoFactorAuthentication()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Anda mesti mengaktifkan pengesahan dua faktor sebelum menggunakan sistem ini.',
            ]);

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
