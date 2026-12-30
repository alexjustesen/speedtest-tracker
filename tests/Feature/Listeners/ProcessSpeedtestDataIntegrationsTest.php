<?php

use App\Events\SpeedtestCompleted;
use App\Jobs\Influxdb\v3\WriteResult;
use App\Listeners\ProcessSpeedtestDataIntegrations;
use App\Models\Result;
use App\Settings\DataIntegrationSettings;
use Illuminate\Support\Facades\Queue;

it('dispatches the InfluxDB v3 write job when the integration is enabled', function () {
    $result = Result::factory()->create();

    app(DataIntegrationSettings::class)->fill(['influxdb_v3_enabled' => true])->save();

    Queue::fake([WriteResult::class]);

    app(ProcessSpeedtestDataIntegrations::class)->handle(new SpeedtestCompleted($result));

    Queue::assertPushed(WriteResult::class, fn (WriteResult $job) => $job->result->is($result));
});

it('does not dispatch the InfluxDB v3 write job when the integration is disabled', function () {
    $result = Result::factory()->create();

    app(DataIntegrationSettings::class)->fill(['influxdb_v3_enabled' => false])->save();

    Queue::fake([WriteResult::class]);

    app(ProcessSpeedtestDataIntegrations::class)->handle(new SpeedtestCompleted($result));

    Queue::assertNotPushed(WriteResult::class);
});
