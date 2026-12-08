<?php

namespace Application\API\Auth\Middleware;

use Closure;
use Domain\Auth\Models\User;
use Domain\Auth\Support\BootstrapRoleNames;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Insights is experimental. Only the super-admin role may open it.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && $user->hasRole(BootstrapRoleNames::SUPER_ADMIN)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'This feature is limited to a super-admin.',
            'code' => 'SUPER_ADMIN_REQUIRED',
        ], 403);
    }
}
