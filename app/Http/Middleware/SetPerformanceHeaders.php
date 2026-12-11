<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPerformanceHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-DNS-Prefetch-Control', 'on');

        if ($request->isMethodSafe() && ! $request->expectsJson()) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
        }

        return $response;
    }
}