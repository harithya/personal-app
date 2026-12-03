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

            // A previous request may have stored the redirect target while the
            // app still generated http URLs. Rewrite it so login does not send
            // the browser to a blocked mixed-content endpoint.
            $intended = $request->hasSession() ? $request->session()->get('url.intended') : null;

            if (is_string($intended) && str_starts_with($intended, 'http://')) {
                $request->session()->put('url.intended', 'https://'.substr($intended, 7));
            }
        }

        return $next($request);
    }
}
