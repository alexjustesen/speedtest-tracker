<?php

use App\Actions\Influxdb\BuildPointData;
use App\Jobs\Influxdb\v3\WriteResult;
use App\Models\Result;
use App\Settings\DataIntegrationSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

const INFLUXDB_V3_WRITE_URL = 'http://influxdb:8181/api/v3/write_lp*';

beforeEach(function () {
    app(DataIntegrationSettings::class)->fill([
        'influxdb_v3_enabled' => true,
        'influxdb_v3_url' => 'http://influxdb:8181/',
        'influxdb_v3_database' => 'speedtest',
        'influxdb_v3_token' => 'secret-token',
        'influxdb_v3_verify_ssl' => true,
    ])->save();
});

it('writes the result as line protocol to the configured database', function () {
    Http::preventStrayRequests();
    Http::fake([INFLUXDB_V3_WRITE_URL => Http::response(status: 204)]);

    $result = Result::factory()->create();

    $job = (new WriteResult($result))->withFakeQueueInteractions();
    $job->handle();

    $job->assertNotFailed();

    Http::assertSent(function (Request $request) use ($result) {
        return $request->method() === 'POST'
            && $request->url() === 'http://influxdb:8181/api/v3/write_lp?db=speedtest&precision=second'
            && $request->hasHeader('Authorization', 'Bearer secret-token')
            && $request->body() === BuildPointData::run($result)->toLineProtocol();
    });
});

it('rethrows connection failures and server errors so the job is retried', function (Closure $response, string $exception) {
    Http::preventStrayRequests();
    Http::fake([INFLUXDB_V3_WRITE_URL => $response()]);

    $job = (new WriteResult(Result::factory()->create()))->withFakeQueueInteractions();

    expect(fn () => $job->handle())->toThrow($exception);

    $job->assertNotFailed();
})->with([
    'connection failure' => [fn () => Http::failedConnection(), ConnectionException::class],
    '500 server error' => [fn () => Http::response('internal error', 500), RequestException::class],
    '429 rate limited' => [fn () => Http::response('slow down', 429), RequestException::class],
]);

it('fails without retrying when InfluxDB rejects the request with 401', function () {
    Http::preventStrayRequests();
    Http::fake([INFLUXDB_V3_WRITE_URL => Http::response(['error' => 'unauthorized'], 401)]);

    $job = (new WriteResult(Result::factory()->create()))->withFakeQueueInteractions();
    $job->handle();

    $job->assertFailedWith(RequestException::class);
});
