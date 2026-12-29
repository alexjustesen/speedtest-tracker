<?php

use App\Enums\ResultStatus;
use App\Mcp\Servers\SpeedtestTrackerServer;
use App\Mcp\Tools\ListResultsTool;
use App\Models\Result;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create(), ['mcp:read']);
});

it('returns the newest results first without the raw data', function () {
    $older = Result::factory()->create(['created_at' => '2026-01-01 08:00:00']);
    $newer = Result::factory()->create(['created_at' => '2026-01-02 08:00:00']);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class);

    $response->assertOk()
        ->assertStructuredContentPath('results.0.id', $newer->id)
        ->assertStructuredContentPath('results.1.id', $older->id)
        ->assertStructuredContentMissingPath('results.0.data')
        ->assertStructuredContentPath('pagination', ['page' => 1, 'per_page' => 25, 'last_page' => 1, 'total' => 2]);
});

it('includes the raw data when requested', function () {
    Result::factory()->create(['data' => ['isp' => 'Example ISP']]);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['include_raw_data' => true]);

    $response->assertOk()
        ->assertStructuredContentPath('results.0.data', ['isp' => 'Example ISP']);
});

it('includes the whole end day when filtering by a date-only range', function () {
    Result::factory()->create(['created_at' => '2025-12-31 23:59:59']);
    $first = Result::factory()->create(['created_at' => '2026-01-01 00:00:00']);
    $last = Result::factory()->create(['created_at' => '2026-01-31 23:00:00']);
    Result::factory()->create(['created_at' => '2026-02-01 00:00:00']);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['start_at' => '2026-01-01', 'end_at' => '2026-01-31']);

    $response->assertOk()
        ->assertStructuredContentPath('results.*.id', [$last->id, $first->id]);
});

it('filters by status, health and schedule', function () {
    $match = Result::factory()->create(['status' => ResultStatus::Completed, 'healthy' => true, 'scheduled' => true]);
    Result::factory()->create(['status' => ResultStatus::Failed, 'healthy' => true, 'scheduled' => true]);
    Result::factory()->create(['status' => ResultStatus::Completed, 'healthy' => false, 'scheduled' => true]);
    Result::factory()->create(['status' => ResultStatus::Completed, 'healthy' => true, 'scheduled' => false]);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['status' => 'completed', 'healthy' => true, 'scheduled' => true]);

    $response->assertOk()
        ->assertStructuredContentPath('results.*.id', [$match->id]);
});

it('filters download and upload ranges given in megabits per second', function () {
    $match = Result::factory()->create(['download' => 12_500_000, 'upload' => 2_500_000]);
    Result::factory()->create(['download' => 12_499_999, 'upload' => 2_500_000]);
    Result::factory()->create(['download' => 12_500_000, 'upload' => 2_500_001]);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['min_download_mbps' => 100, 'max_upload_mbps' => 20]);

    $response->assertOk()
        ->assertStructuredContentPath('results.*.id', [$match->id]);
});

it('filters by a ping range in milliseconds', function () {
    $match = Result::factory()->create(['ping' => 20]);
    Result::factory()->create(['ping' => 9.9]);
    Result::factory()->create(['ping' => 30.1]);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['min_ping' => 10, 'max_ping' => 30]);

    $response->assertOk()
        ->assertStructuredContentPath('results.*.id', [$match->id]);
});

it('sorts results by the requested field', function () {
    $slow = Result::factory()->create(['ping' => 40]);
    $fast = Result::factory()->create(['ping' => 10]);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['sort' => 'ping']);

    $response->assertOk()
        ->assertStructuredContentPath('results.*.id', [$fast->id, $slow->id]);
});

it('returns the requested page of results', function () {
    Result::factory()->create(['created_at' => '2026-01-03 08:00:00']);
    Result::factory()->create(['created_at' => '2026-01-02 08:00:00']);
    $oldest = Result::factory()->create(['created_at' => '2026-01-01 08:00:00']);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['limit' => 2, 'page' => 2]);

    $response->assertOk()
        ->assertStructuredContentPath('results.*.id', [$oldest->id])
        ->assertStructuredContentPath('pagination', ['page' => 2, 'per_page' => 2, 'last_page' => 2, 'total' => 3]);
});

it('rejects a limit above the maximum page size', function () {
    config(['json-api-paginate.max_results' => 100]);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['limit' => 101]);

    $response->assertHasErrors(['The limit field must not be greater than 100.']);
});

it('rejects an unknown status', function () {
    $response = SpeedtestTrackerServer::tool(ListResultsTool::class, ['status' => 'finished']);

    $response->assertHasErrors(['The selected status is invalid.']);
});

it('is not available to a token without the mcp:read ability', function () {
    Sanctum::actingAs(User::factory()->create(), ['results:read']);

    $response = SpeedtestTrackerServer::tool(ListResultsTool::class);

    $response->assertNotRegistered();
});
