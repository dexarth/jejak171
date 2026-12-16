<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login with a passkey is switched off unless PASSKEYS_ENABLED is true. The passkey routes stay registered (the
 * generated Wayfinder code for them is imported by two pages, so it must keep being generated), so this answers
 * 404 for every one of them: a hidden button alone would leave the endpoints working.
 */
class BlockPasskeysWhenDisabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('jejak.passkeys_enabled') && $request->routeIs('passkey.*', 'well-known.passkeys')) {
            abort(404);
        }

        return $next($request);
    }
}
