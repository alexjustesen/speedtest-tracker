<?php

use App\Enums\ResultStatus;
use App\Mcp\Servers\SpeedtestTrackerServer;
use App\Mcp\Tools\GetLatestResultTool;
use App\Models\Result;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create(), ['mcp:read']);
});

it('returns the most recent result without the raw data', function () {
    Result::factory()->create(['created_at' => '2026-01-01 08:00:00']);
    $latest = Result::factory()->create(['created_at' => '2026-01-02 08:00:00']);

    $response = SpeedtestTrackerServer::tool(GetLatestResultTool::class);

    $response->assertOk()
        ->assertStructuredContentPath('result.id', $latest->id)
        ->assertStructuredContentMissingPath('result.data');
});

it('returns the most recent result matching the filters', function () {
    $completed = Result::factory()->create(['status' => ResultStatus::Completed, 'created_at' => '2026-01-01 08:00:00']);
    Result::factory()->create(['status' => ResultStatus::Failed, 'created_at' => '2026-01-02 08:00:00']);

    $response = SpeedtestTrackerServer::tool(GetLatestResultTool::class, ['status' => 'completed']);

    $response->assertOk()
        ->assertStructuredContentPath('result.id', $completed->id);
});

it('returns an error when no result matches the filters', function () {
    Result::factory()->create(['status' => ResultStatus::Failed]);

    $response = SpeedtestTrackerServer::tool(GetLatestResultTool::class, ['status' => 'completed']);

    $response->assertHasErrors(['No results matched the given filters.']);
});
