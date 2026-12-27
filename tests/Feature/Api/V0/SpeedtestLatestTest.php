<?php

use App\Enums\ResultStatus;
use App\Models\Result;
use Illuminate\Support\Carbon;

use function Pest\Laravel\travelTo;

test('the legacy latest endpoint returns a 410 during the first 15 minutes of every hour', function (string $time) {
    Result::factory()->create();
    travelTo(Carbon::parse($time, 'UTC'));

    $response = $this->getJson('/api/speedtest/latest');

    $response->assertGone()
        ->assertExactJson([
            'message' => 'This endpoint is deprecated and will be removed in a future release. Use /api/v1/results/latest with an API token instead.',
            'error' => 'Gone',
            'documentation_url' => 'https://docs.speedtest-tracker.dev/api/deprecations',
        ]);
})->with([
    'top of the hour' => '2026-06-15 12:00:00',
    'end of the window' => '2026-06-15 12:14:59',
]);

test('the legacy latest endpoint returns the latest result in mbits outside the brownout window', function (string $time) {
    $result = Result::factory()->create([
        'status' => ResultStatus::Completed,
        'ping' => 12.5,
        'download' => 125_000_000,
        'upload' => 62_500_000,
    ]);
    travelTo(Carbon::parse($time, 'UTC'));

    $response = $this->getJson('/api/speedtest/latest');

    $response->assertOk()
        ->assertJsonPath('message', 'ok')
        ->assertJsonPath('data.id', $result->id)
        ->assertJsonPath('data.ping', 12.5)
        ->assertJsonPath('data.download', 1000)
        ->assertJsonPath('data.upload', 500)
        ->assertJsonPath('data.failed', false);
})->with([
    'start of the open period' => '2026-06-15 12:15:00',
    'end of the hour' => '2026-06-15 12:59:59',
]);

test('the legacy latest endpoint measures the brownout window in UTC', function () {
    Result::factory()->create();

    // 12:05 in India Standard Time (UTC+5:30) is 06:35 UTC, outside the window.
    travelTo(Carbon::parse('2026-06-15 12:05:00', 'Asia/Kolkata'));

    $this->getJson('/api/speedtest/latest')->assertOk();
});

test('the legacy latest endpoint sends deprecation headers on every response', function (string $time) {
    Result::factory()->create();
    travelTo(Carbon::parse($time, 'UTC'));

    $response = $this->getJson('/api/speedtest/latest');

    $response->assertHeader('Deprecation', '@'.Carbon::parse('2026-12-27 00:00:00', 'UTC')->getTimestamp())
        ->assertHeader('Link', '<https://docs.speedtest-tracker.dev/api/deprecations>; rel="deprecation"; type="text/html"');
})->with([
    'during the brownout' => '2026-06-15 12:05:00',
    'outside the brownout' => '2026-06-15 12:30:00',
]);
