<?php

namespace Addons\LicenseBypass\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BypassHookMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!$response instanceof \Illuminate\Http\Response) {
            return $response;
        }

        if (strpos($response->headers->get('Content-Type'), 'text/html') === false) {
            return $response;
        }

        $content = $response->getContent();

        // Inject into Sidebar before Addon Manager
        if (strpos($content, '<!-- Addon Manager -->') !== false) {
            $hookHtml = view('license_bypass::hooks.sidebar')->render();
            $content = str_replace('<!-- Addon Manager -->', $hookHtml . "\n" . '<!-- Addon Manager -->', $content);
        }

        $response->setContent($content);

        return $response;
    }
}
