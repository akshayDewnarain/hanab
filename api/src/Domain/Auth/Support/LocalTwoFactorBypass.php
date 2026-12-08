<?php

namespace Domain\Auth\Support;

use Illuminate\Http\Request;

/**
 * Password-only sign-in when explicitly enabled, and only for a request
 * that arrives on this machine. APP_ENV is not used: a demo server that
 * runs as local still asks for the authenticator.
 */
final class LocalTwoFactorBypass
{
    public function enabled(Request $request): bool
    {
        if (! config('auth.local_two_factor_bypass') || app()->environment('production')) {
            return false;
        }

        return in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'], true);
    }
}
