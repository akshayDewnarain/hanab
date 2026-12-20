<?php

namespace Application\API\Auth\Middleware;

use Closure;
use Domain\Auth\Models\User;
use Domain\Auth\Support\WorkspaceModules;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspace
{
    public function handle(Request $request, Closure $next, string $workspace): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && WorkspaceModules::allows($user, $workspace), 403);

        return $next($request);
    }
}
