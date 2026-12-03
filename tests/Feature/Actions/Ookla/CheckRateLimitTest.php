<?php

use App\Actions\Ookla\CheckRateLimit;
use App\Enums\ResultStatus;
use App\Events\SpeedtestSkipped;
use App\Jobs\Ookla\SkipSpeedtestJob;
use App\Models\Result;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

const RATE_LIMIT_BODY = 'Too many requests received. You may run the Speedtest CLI on a single computer for personal, non-commercial use only. For commercial licensing, visit https://www.ookla.com/speedtest-embedded.';

beforeEach(function () {
    Event::fake();

    CheckRateLimit::partialMock()
        ->shouldReceive('macAddress')
        ->andReturn('7e:9f:02:70:0d:d4');
});

test('device id is the sha256 of the uppercase mac address', function (string $mac, string $deviceId) {
    expect(CheckRateLimit::deviceId($mac))->toBe($deviceId);
})->with([
    ['84:47:09:4e:9a:39', 'fa9605d0a86944218b0053073eb52e87ff5fecc5d8da845e12a06bd3b8e6d6fc'],
    ['7e:9f:02:70:0d:d4', 'f9f59202bc2c7722cf8c3b9e1471c9aefe699ae4ece31e0c88eba14313018281'],
]);

test('returns the rate limit message when ookla responds with 429', function () {
    Http::fake([CheckRateLimit::CONFIG_URL.'*' => Http::response(RATE_LIMIT_BODY, 429)]);

    expect(CheckRateLimit::run())->toBe('Ookla rate limit reached: Too many requests received.');

    Http::assertSent(fn (Request $request) => $request['deviceId'] === 'f9f59202bc2c7722cf8c3b9e1471c9aefe699ae4ece31e0c88eba14313018281');
});

test('returns null when not rate limited', function () {
    Http::fake([CheckRateLimit::CONFIG_URL.'*' => Http::response(['app' => []], 200)]);

    expect(CheckRateLimit::run())->toBeNull();
});

test('fails open when the request fails', function () {
    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    expect(CheckRateLimit::run())->toBeNull();
});

test('skip job skips the speedtest when rate limited', function () {
    Http::fake([CheckRateLimit::CONFIG_URL.'*' => Http::response(RATE_LIMIT_BODY, 429)]);

    $result = Result::factory()->create(['status' => ResultStatus::Checking]);

    [$job, $batch] = (new SkipSpeedtestJob($result))->withFakeBatch();
    $job->handle();

    $result->refresh();

    expect($batch->cancelled())->toBeTrue()
        ->and($result->status)->toBe(ResultStatus::Skipped)
        ->and($result->data['message'])->toBe('Ookla rate limit reached: Too many requests received.');

    Event::assertDispatched(SpeedtestSkipped::class);
});

test('skip job continues when not rate limited', function () {
    Http::fake([CheckRateLimit::CONFIG_URL.'*' => Http::response(['app' => []], 200)]);

    $result = Result::factory()->create([
        'status' => ResultStatus::Checking,
        'scheduled' => false,
    ]);

    [$job, $batch] = (new SkipSpeedtestJob($result))->withFakeBatch();
    $job->handle();

    expect($batch->cancelled())->toBeFalse()
        ->and($result->refresh()->status)->toBe(ResultStatus::Checking);

    Event::assertNotDispatched(SpeedtestSkipped::class);
});
