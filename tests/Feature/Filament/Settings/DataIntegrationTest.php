<?php

use App\Enums\UserRole;
use App\Filament\Pages\Settings\DataIntegration;
use App\Models\User;
use App\Settings\DataIntegrationSettings;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('stores the InfluxDB v2 token encrypted', function () {
    Livewire::test(DataIntegration::class)
        ->fillForm([
            'influxdb_v2_enabled' => true,
            'influxdb_v2_url' => 'http://influxdb:8086',
            'influxdb_v2_org' => 'speedtest',
            'influxdb_v2_bucket' => 'results',
            'influxdb_v2_token' => 'secret-token',
            'influxdb_v2_verify_ssl' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $storedPayload = DB::table('settings')
        ->where('group', 'dataintegration')
        ->where('name', 'influxdb_v2_token')
        ->value('payload');

    expect($storedPayload)->not->toContain('secret-token')
        ->and(app(DataIntegrationSettings::class)->influxdb_v2_token)->toBe('secret-token');
});

it('stores the InfluxDB v3 token encrypted', function () {
    Livewire::test(DataIntegration::class)
        ->fillForm([
            'influxdb_v3_enabled' => true,
            'influxdb_v3_url' => 'http://influxdb:8181',
            'influxdb_v3_database' => 'speedtest',
            'influxdb_v3_token' => 'secret-token',
            'influxdb_v3_verify_ssl' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $storedPayload = DB::table('settings')
        ->where('group', 'dataintegration')
        ->where('name', 'influxdb_v3_token')
        ->value('payload');

    expect($storedPayload)->not->toContain('secret-token')
        ->and(app(DataIntegrationSettings::class)->influxdb_v3_token)->toBe('secret-token');
});

it('requires the InfluxDB v3 connection details when the integration is enabled', function () {
    Livewire::test(DataIntegration::class)
        ->fillForm([
            'influxdb_v3_enabled' => true,
            'influxdb_v3_url' => null,
            'influxdb_v3_database' => null,
            'influxdb_v3_token' => null,
        ])
        ->call('save')
        ->assertHasFormErrors([
            'influxdb_v3_url' => 'required',
            'influxdb_v3_database' => 'required',
            'influxdb_v3_token' => 'required',
        ]);
});
