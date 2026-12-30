<?php

use App\Enums\ResultStatus;
use App\Jobs\Influxdb\v3\BulkWriteResults;
use App\Models\Result;
use App\Models\User;
use App\Settings\DataIntegrationSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    app(DataIntegrationSettings::class)->fill([
        'influxdb_v3_enabled' => true,
        'influxdb_v3_url' => 'http://influxdb:8181',
        'influxdb_v3_database' => 'speedtest',
        'influxdb_v3_token' => 'secret-token',
        'influxdb_v3_verify_ssl' => true,
    ])->save();
});

it('writes every completed result and notifies the user', function () {
    Http::preventStrayRequests();
    Http::fake(['http://influxdb:8181/api/v3/write_lp*' => Http::response(status: 204)]);

    $user = User::factory()->create();
    $completed = Result::factory()->count(2)->create(['status' => ResultStatus::Completed]);
    $failed = Result::factory()->create(['status' => ResultStatus::Failed]);

    $job = (new BulkWriteResults($user))->withFakeQueueInteractions();
    $job->handle();

    $job->assertNotFailed();

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) use ($completed, $failed) {
        return str_contains($request->body(), "result_id={$completed[0]->id},")
            && str_contains($request->body(), "result_id={$completed[1]->id},")
            && ! str_contains($request->body(), "result_id={$failed->id},");
    });

    expect($user->notifications()->sole()->data['title'])
        ->toBe(__('settings/data_integration.influxdb_bulk_write_success'));
});

it('notifies the user and fails when InfluxDB returns a 500', function () {
    Http::preventStrayRequests();
    Http::fake(['http://influxdb:8181/api/v3/write_lp*' => Http::response('internal error', 500)]);

    $user = User::factory()->create();
    Result::factory()->create(['status' => ResultStatus::Completed]);

    $job = (new BulkWriteResults($user))->withFakeQueueInteractions();
    $job->handle();

    $job->assertFailedWith(RequestException::class);

    expect($user->notifications()->sole()->data['title'])
        ->toBe(__('settings/data_integration.influxdb_bulk_write_failed'));
});
