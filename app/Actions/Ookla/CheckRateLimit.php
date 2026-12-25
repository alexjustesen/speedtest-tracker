<?php

namespace App\Actions\Ookla;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Checks if the Ookla CLI is rate limited before running a speedtest.
 *
 * The CLI fetches its config from the endpoint below before every test, and Ookla
 * rate limits per device. The CLI's device ID is the sha256 hash of the MAC address
 * (uppercase, colon separated) of the interface it uses. This is undocumented
 * CLI behaviour, so any unexpected result fails open and lets the test run.
 */
class CheckRateLimit
{
    use AsAction;

    public const CONFIG_URL = 'https://cli.speedtest.net/api/cli/config';

    /**
     * Returns the rate limit message when the CLI is rate limited, otherwise null.
     */
    public function handle(): ?string
    {
        $macAddress = $this->macAddress();

        if ($macAddress === null) {
            return null;
        }

        try {
            $response = Http::timeout(10)->get(self::CONFIG_URL, [
                'deviceId' => self::deviceId($macAddress),
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to check the Ookla rate limit, running the speedtest anyway.', [$e->getMessage()]);

            return null;
        }

        if ($response->status() !== 429) {
            return null;
        }

        // Keep the first sentence, e.g. "Too many requests received."
        $reason = preg_match('/^.*?\.(?=\s|$)/', trim($response->body()), $matches)
            ? $matches[0]
            : 'Too many requests received.';

        return 'Ookla rate limit reached: '.$reason;
    }

    /**
     * The Ookla CLI device ID for a MAC address.
     */
    public static function deviceId(string $macAddress): string
    {
        return hash('sha256', strtoupper(trim($macAddress)));
    }

    /**
     * The MAC address of the configured interface, or the default route interface.
     */
    public function macAddress(): ?string
    {
        $interface = config('speedtest.interface') ?: $this->defaultInterface();

        if (blank($interface) || ! preg_match('/^[\w.:@-]+$/', $interface)) {
            return null;
        }

        $address = @file_get_contents("/sys/class/net/{$interface}/address");

        if ($address === false || ! preg_match('/^([0-9a-f]{2}:){5}[0-9a-f]{2}$/i', trim($address))) {
            return null;
        }

        return trim($address);
    }

    /**
     * The interface of the default route, read from /proc/net/route.
     */
    protected function defaultInterface(): ?string
    {
        $routes = @file('/proc/net/route', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach (array_slice($routes ?: [], 1) as $route) {
            $columns = preg_split('/\s+/', trim($route));

            if (($columns[1] ?? null) === '00000000') {
                return $columns[0];
            }
        }

        return null;
    }
}
