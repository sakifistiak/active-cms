<?php

namespace App\Http\Middleware;

use Closure;

class HttpsProtocol {
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (env('FORCE_HTTPS') == "On" && !$request->secure()) {
            $host = strtolower($request->getHost());
            $localHosts = ['127.0.0.1', 'localhost', '::1'];
            if (in_array($host, $localHosts, true) || str_ends_with($host, '.localhost')) {
                return $next($request);
            }

            return redirect()->secure($request->getRequestUri());
        }

        return $next($request);
    }
}
