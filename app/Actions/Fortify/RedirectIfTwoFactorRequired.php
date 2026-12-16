<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

/**
 * Fortify's login step that asks for the authentication code. While TWO_FACTOR_REQUIRED is off
 * (config jejak.two_factor_required), nobody is asked, not even an account that set it up earlier.
 */
class RedirectIfTwoFactorRequired extends RedirectIfTwoFactorAuthenticatable
{
    public function handle($request, $next)
    {
        if (! config('jejak.two_factor_required')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
