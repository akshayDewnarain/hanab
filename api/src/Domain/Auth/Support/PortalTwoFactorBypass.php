<?php

namespace Domain\Auth\Support;

use Domain\Auth\Models\User;

/**
 * Demo-only password sign-in for customer portal accounts.
 * Internal accounts still need an authenticator. Production ignores the flag.
 */
final class PortalTwoFactorBypass
{
    public function enabled(User $user): bool
    {
        if (! config('auth.portal_two_factor_bypass') || app()->environment('production')) {
            return false;
        }

        return $user->hasPortalAccess() && ! $user->hasInternalWorkspace();
    }
}
