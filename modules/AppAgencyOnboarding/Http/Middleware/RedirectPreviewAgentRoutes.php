<?php

namespace Modules\AppAgencyOnboarding\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;
use Symfony\Component\HttpFoundation\Response;

class RedirectPreviewAgentRoutes
{
    public function handle(Request $request, Closure $next, string $agentKey): Response
    {
        if (AgentCatalog::isLive($agentKey)) {
            return $next($request);
        }

        if (Route::has('portal.agents.coming-soon')) {
            return redirect()->route('portal.agents.coming-soon', ['agent' => $agentKey]);
        }

        $label = (string) (AgentCatalog::get($agentKey)['label'] ?? $agentKey);

        return redirect()
            ->route('portal.dashboard')
            ->with('info', __(':name is coming soon.', ['name' => $label]));
    }
}