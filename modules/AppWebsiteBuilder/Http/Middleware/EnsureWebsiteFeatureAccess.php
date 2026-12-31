<?php

namespace Modules\AppWebsiteBuilder\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\AppWebsiteBuilder\Support\WebsiteTeamAccess;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebsiteFeatureAccess
{
    public function handle(Request $request, Closure $next, string $feature = 'create_site'): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 403);
        WebsiteTeamAccess::ensureWebsiteWorkspaceIsReady($user);

        if ($feature === 'any') {
            abort_unless(WebsiteTeamAccess::canAccessAnyFeature($user), 403);

            return $next($request);
        }

        abort_unless(WebsiteTeamAccess::canAccessFeature($user, $feature), 403);

        return $next($request);
    }
}