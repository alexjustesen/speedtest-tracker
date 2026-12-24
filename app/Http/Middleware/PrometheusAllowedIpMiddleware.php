<?php

namespace App\Http\Middleware;

use App\Settings\DataIntegrationSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class PrometheusAllowedIpMiddleware
{
    public function __construct(
        protected DataIntegrationSettings $settings
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request):Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (blank($this->settings->prometheus_allowed_ips)) {
            return $next($request);
        }

        if (IpUtils::checkIp((string) $request->ip(), $this->settings->prometheus_allowed_ips)) {
            return $next($request);
        }

        abort(403);
    }
}
