<?php

use App\Mcp\Servers\SpeedtestTrackerServer;
use App\Mcp\Tools\ListOoklaServersTool;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

it('returns the mapped Ookla servers', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.speedtest.net/api/js/servers*' => Http::response([
            ['id' => '1234', 'host' => 'speedtest.example.com:8080', 'sponsor' => 'Example ISP', 'name' => 'Springfield', 'country' => 'United States'],
        ]),
    ]);
    Sanctum::actingAs(User::factory()->create(), ['mcp:read', 'ookla:list-servers']);

    $response = SpeedtestTrackerServer::tool(ListOoklaServersTool::class);

    $response->assertOk()
        ->assertExactStructuredContent([
            'servers' => [
                ['id' => '1234', 'host' => 'speedtest.example.com:8080', 'name' => 'Example ISP', 'location' => 'Springfield', 'country' => 'United States'],
            ],
        ]);
});

it('is not available to a token without the ookla:list-servers ability', function () {
    Http::preventStrayRequests();
    Sanctum::actingAs(User::factory()->create(), ['mcp:read']);

    $response = SpeedtestTrackerServer::tool(ListOoklaServersTool::class);

    $response->assertNotRegistered();
});
