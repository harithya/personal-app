<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tailscale Serve terminates TLS before forwarding the request over plain
 * HTTP. Without a reliable X-Forwarded-Proto header Laravel keeps generating
 * http:// URLs, which browsers block as mixed content on the HTTPS page.
 * Requests that arrive through the tailnet hostname are always HTTPS here.
 */
class ForceTailscaleHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (str_ends_with($request->getHost(), '.ts.net')) {
            URL::forceScheme('https');
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}
