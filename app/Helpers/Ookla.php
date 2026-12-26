<?php

namespace App\Helpers;

use Illuminate\Support\Arr;
use Symfony\Component\Process\Exception\ProcessFailedException;

class Ookla
{
    /**
     * The error message used when Ookla rate limits the CLI.
     */
    public const RATE_LIMIT_MESSAGE = 'Ookla rate limit reached: Too many requests received. Try running speedtests less often.';

    /**
     * Gets the error messages from a failed CLI process exception.
     */
    public static function getErrorMessage(ProcessFailedException $exception): string
    {
        // The rate limit error is written as plain text and takes priority over any other errors.
        if (self::isRateLimited($exception->getProcess()->getErrorOutput())) {
            return self::RATE_LIMIT_MESSAGE;
        }

        $messages = explode(PHP_EOL, $exception->getMessage());
        $errorMessages = [];

        foreach ($messages as $message) {
            $decoded = json_decode($message, true);
            if (json_last_error() === JSON_ERROR_NONE && isset($decoded['message'])) {
                $errorMessages[] = $decoded['message'];
            }
        }

        // Some errors are written as plain text, not JSON.
        if (empty($errorMessages)) {
            $plainTextMessage = self::getPlainTextErrorMessage($exception->getProcess()->getErrorOutput());

            if ($plainTextMessage) {
                $errorMessages[] = $plainTextMessage;
            }
        }

        // If no valid messages, use the placeholder
        if (empty($errorMessages)) {
            $errorMessages[] = 'An unexpected error occurred while running the Ookla CLI.';
        }

        // Remove duplicates and concatenate
        return implode(' | ', array_unique($errorMessages));
    }

    /**
     * Checks if the CLI error output contains the Ookla rate limit error, e.g.
     * "[2026-11-02 02:24:05.521] [error] Limit reached: Too many requests received. ...".
     */
    protected static function isRateLimited(string $errorOutput): bool
    {
        return (bool) preg_match('/\[error\]\s*Limit reached:/i', $errorOutput);
    }

    /**
     * Extracts a plain text error from the CLI error output, e.g.
     * "[2026-11-02 02:24:05.521] [error] Configuration - ...".
     */
    protected static function getPlainTextErrorMessage(string $errorOutput): ?string
    {
        $position = stripos($errorOutput, '[error]');

        if ($position === false) {
            return null;
        }

        $message = substr($errorOutput, $position + strlen('[error]'));

        // Collapse multi-line output into a single line.
        $message = trim(preg_replace('/\s+/', ' ', $message));

        // Keep only the first sentence, e.g. "Limit reached: Too many requests received."
        if (preg_match('/^.*?\.(?=\s|$)/', $message, $matches)) {
            $message = $matches[0];
        }

        return $message !== '' ? $message : null;
    }

    /**
     * Clamps negative metric values the CLI sometimes returns to zero.
     */
    public static function clampNegativeValues(?array $output): ?array
    {
        if ($output === null) {
            return null;
        }

        $paths = [
            'ping.latency',
            'download.bandwidth',
            'download.bytes',
            'upload.bandwidth',
            'upload.bytes',
        ];

        foreach ($paths as $path) {
            $value = Arr::get($output, $path);

            if (is_numeric($value) && $value < 0) {
                Arr::set($output, $path, 0);
            }
        }

        return $output;
    }

    public static function getConfigServers(): ?array
    {
        $list = [];

        if (blank(config('speedtest.servers'))) {
            return null;
        }

        $servers = collect(array_map(
            'trim',
            explode(',', config('speedtest.servers'))
        ));

        if (! count($servers)) {
            return null;
        }

        $list = $servers->mapWithKeys(function ($serverId) {
            return [$serverId => $serverId.' (Config server)'];
        })->sort()->toArray();

        return $list;
    }
}
