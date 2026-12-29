<?php

use App\Mcp\Servers\SpeedtestTrackerServer;
use App\Mcp\Tools\GetResultTool;
use App\Models\Result;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create(), ['mcp:read']);
});

it('returns the result without the raw data', function () {
    $result = Result::factory()->create(['ping' => 12.5]);

    $response = SpeedtestTrackerServer::tool(GetResultTool::class, ['id' => $result->id]);

    $response->assertOk()
        ->assertStructuredContentPath('result.id', $result->id)
        ->assertStructuredContentPath('result.ping', 12.5)
        ->assertStructuredContentMissingPath('result.data');
});

it('includes the raw data when requested', function () {
    $result = Result::factory()->create(['data' => ['isp' => 'Example ISP']]);

    $response = SpeedtestTrackerServer::tool(GetResultTool::class, ['id' => $result->id, 'include_raw_data' => true]);

    $response->assertOk()
        ->assertStructuredContentPath('result.data', ['isp' => 'Example ISP']);
});

it('returns an error when the result does not exist', function () {
    $response = SpeedtestTrackerServer::tool(GetResultTool::class, ['id' => 999]);

    $response->assertHasErrors(['Result 999 was not found.']);
});

it('rejects a request without an id', function () {
    $response = SpeedtestTrackerServer::tool(GetResultTool::class);

    $response->assertHasErrors(['The id field is required.']);
});
