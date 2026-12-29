<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browns out the deprecated legacy API so users notice before it is removed.
 *
 * During the first BROWNOUT_MINUTES of every hour (UTC) requests are rejected
 * with a 410 Gone response. Outside that window requests are handled as usual.
 * Every response carries RFC 9745 deprecation headers.
 */
class LegacyApiBrownoutMiddleware
{
    /**
     * Number of minutes, counted from the top of every hour in UTC, that requests are rejected.
     */
    public const BROWNOUT_MINUTES = 15;

    public const DEPRECATED_AT = '2026-12-27 00:00:00 UTC';

    public const DOCUMENTATION_URL = 'https://docs.speedtest-tracker.dev/api/deprecations';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $this->isBrownoutWindow()
            ? response()->json([
                'message' => 'This endpoint is deprecated and will be removed in a future release. Use /api/v1/results/latest with an API token instead.',
                'error' => 'Gone',
                'documentation_url' => self::DOCUMENTATION_URL,
            ], Response::HTTP_GONE)
            : $next($request);

        $response->headers->set('Deprecation', '@'.CarbonImmutable::parse(self::DEPRECATED_AT)->getTimestamp());
        $response->headers->set('Link', '<'.self::DOCUMENTATION_URL.'>; rel="deprecation"; type="text/html"');

        return $response;
    }

    protected function isBrownoutWindow(): bool
    {
        return now()->utc()->minute < self::BROWNOUT_MINUTES;
    }
}
