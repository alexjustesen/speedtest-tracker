<?php

use App\Jobs\Influxdb\v3\TestConnectionJob;
use App\Models\User;
use App\Settings\DataIntegrationSettings;
use Illuminate\Http\Client\Request;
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

it('writes a test point and notifies the user of success', function () {
    Http::preventStrayRequests();
    Http::fake(['http://influxdb:8181/api/v3/write_lp*' => Http::response(status: 204)]);

    $user = User::factory()->create();

    (new TestConnectionJob($user))->handle();

    Http::assertSent(fn (Request $request) => str_starts_with($request->body(), 'speedtest,service=faker download=420i,ping=4.321,upload=69i '));

    expect($user->notifications()->sole()->data['title'])
        ->toBe(__('settings/data_integration.influxdb_test_success'));
});

it('notifies the user of failure when the connection cannot be made', function () {
    Http::preventStrayRequests();
    Http::fake(['http://influxdb:8181/api/v3/write_lp*' => Http::failedConnection()]);

    $user = User::factory()->create();

    (new TestConnectionJob($user))->handle();

    expect($user->notifications()->sole()->data['title'])
        ->toBe(__('settings/data_integration.influxdb_test_failed'));
});
