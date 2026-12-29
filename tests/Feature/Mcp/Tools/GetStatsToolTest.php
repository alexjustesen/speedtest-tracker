<?php

use App\Mcp\Servers\SpeedtestTrackerServer;
use App\Mcp\Tools\GetStatsTool;
use App\Models\Result;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create(), ['mcp:read']);
});

it('aggregates only the results within the date range', function () {
    Result::factory()->create(['ping' => 100, 'download' => 1_000, 'upload' => 1_000, 'created_at' => '2025-12-31 12:00:00']);
    Result::factory()->create(['ping' => 10, 'download' => 2_000, 'upload' => 500, 'created_at' => '2026-01-01 09:00:00']);
    Result::factory()->create(['ping' => 20, 'download' => 4_000, 'upload' => 1_500, 'created_at' => '2026-01-31 15:00:00']);

    $response = SpeedtestTrackerServer::tool(GetStatsTool::class, ['start_at' => '2026-01-01', 'end_at' => '2026-01-31']);

    $response->assertOk()
        ->assertStructuredContentPath('stats.total_results', 2)
        ->assertStructuredContentPath('stats.ping', ['avg' => 15, 'min' => 10, 'max' => 20])
        ->assertStructuredContentPath('stats.download.avg', 3_000)
        ->assertStructuredContentPath('stats.upload.max', 1_500);
});

it('returns a zero total when no results are in the date range', function () {
    Result::factory()->create(['created_at' => '2025-12-31 12:00:00']);

    $response = SpeedtestTrackerServer::tool(GetStatsTool::class, ['start_at' => '2026-01-01']);

    $response->assertOk()
        ->assertExactStructuredContent(['stats' => ['total_results' => 0]]);
});

it('rejects an invalid date', function () {
    $response = SpeedtestTrackerServer::tool(GetStatsTool::class, ['end_at' => 'not-a-date']);

    $response->assertHasErrors(['The end at field must be a valid date.']);
});
