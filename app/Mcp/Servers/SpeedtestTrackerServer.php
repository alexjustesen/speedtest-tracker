<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetLatestResultTool;
use App\Mcp\Tools\GetResultTool;
use App\Mcp\Tools\GetStatsTool;
use App\Mcp\Tools\ListOoklaServersTool;
use App\Mcp\Tools\ListResultsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('Speedtest Tracker')]
#[Instructions(<<<'MARKDOWN'
    Read-only access to the internet speed test results recorded by this Speedtest Tracker instance.
    No tool on this server changes data or starts a speed test.

    Units used by every tool:
    - `ping` is the latency in milliseconds.
    - `download` and `upload` are bandwidth in bytes per second. The `*_bits` fields are bits per second
      and the `*_bits_human` fields are formatted for display (for example "925.12 Mbps").
    - Filters named `*_mbps` take megabits per second.
    - Timestamps are in the application's timezone.

    Use `get-latest-result` for the current state of the connection, `get-stats` for averages and extremes
    over a period, and `list-results` to inspect individual results. Raw speed test output is excluded
    unless `include_raw_data` is true, because it is large and contains network details such as IP addresses.
    MARKDOWN)]
class SpeedtestTrackerServer extends Server
{
    protected array $tools = [
        GetLatestResultTool::class,
        GetResultTool::class,
        ListResultsTool::class,
        GetStatsTool::class,
        ListOoklaServersTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];

    /**
     * Report the application's build version as the server version.
     */
    protected function boot(): void
    {
        $this->version = config('speedtest.build_version');
    }
}
