<?php

namespace App\Actions\Influxdb\v3;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use InfluxDB2\Point;
use Lorisleiva\Actions\Concerns\AsAction;

class WritePoints
{
    use AsAction;

    /**
     * Write one or more points to InfluxDB 3 using the native line protocol endpoint.
     *
     * @param  Point|array<int, Point>  $points
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function handle(Point|array $points): void
    {
        $lines = collect(Arr::wrap($points))
            ->map(fn (Point $point): ?string => $point->toLineProtocol())
            ->filter()
            ->implode("\n");

        if (blank($lines)) {
            return;
        }

        CreateClient::run()
            ->withBody($lines, 'text/plain; charset=utf-8')
            ->post('/api/v3/write_lp')
            ->throw();
    }
}
