<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUntrustedProxyHeaders
{
    /**
     * Forwarded headers that are only honored when sent by a trusted proxy.
     *
     * @var array<int, string>
     */
    protected const FORWARDED_HEADERS = [
        'X-Forwarded-For',
        'X-Forwarded-Host',
        'X-Forwarded-Port',
        'X-Forwarded-Proto',
        'X-Forwarded-Prefix',
    ];

    /**
     * Log a warning when a request carries X-Forwarded-* headers from a proxy that is not trusted,
     * so a reverse proxy missing from TRUSTED_PROXIES shows up in the logs.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->hasForwardedHeaders($request) && ! $request->isFromTrustedProxy()) {
            $this->logUntrustedProxy($request->server('REMOTE_ADDR'));
        }

        return $next($request);
    }

    /**
     * Determine if the request carries any X-Forwarded-* headers.
     */
    protected function hasForwardedHeaders(Request $request): bool
    {
        foreach (self::FORWARDED_HEADERS as $header) {
            if ($request->headers->has($header)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Log the untrusted proxy at most once an hour per address to avoid flooding the logs.
     */
    protected function logUntrustedProxy(?string $proxyIp): void
    {
        if (! Cache::add('untrusted-proxy-warning:'.$proxyIp, true, now()->addHour())) {
            return;
        }

        Log::warning("Ignoring X-Forwarded headers from untrusted proxy {$proxyIp}. Set TRUSTED_PROXIES if this is your reverse proxy.");
    }
}
