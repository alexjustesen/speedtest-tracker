<?php

use App\Jobs\Ookla\SelectSpeedtestServerJob;
use App\Models\Result;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

const OOKLA_SERVERS_URL = 'https://www.speedtest.net/api/js/servers*';

test('selects the first server that is not blocked', function () {
    Http::preventStrayRequests();
    Http::fake([
        OOKLA_SERVERS_URL => Http::response([
            ['id' => '111', 'sponsor' => 'Blocked ISP', 'name' => 'Blocked City'],
            ['id' => '222', 'sponsor' => 'Allowed ISP', 'name' => 'Allowed City'],
        ]),
    ]);

    config(['speedtest.blocked_servers' => '111']);

    $result = Result::factory()->create([
        'data' => ['server' => ['id' => null]],
        'scheduled' => false,
    ]);

    (new SelectSpeedtestServerJob($result))->handle();

    expect($result->refresh()->server_id)->toBe(222);
});

test('does not select a server when the servers api fails', function () {
    Http::preventStrayRequests();
    Sleep::fake();
    Http::fake([
        OOKLA_SERVERS_URL => Http::response('Service Unavailable', 503),
    ]);

    config(['speedtest.blocked_servers' => '111']);

    $result = Result::factory()->create([
        'data' => ['server' => ['id' => null]],
        'scheduled' => false,
    ]);

    (new SelectSpeedtestServerJob($result))->handle();

    expect($result->refresh()->server_id)->toBeNull();
});
