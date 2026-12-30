<?php

use App\Settings\DataIntegrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Store the token the way installs created before the migration stored it.
 */
function storePlainTextInfluxdbV2Token(?string $token): void
{
    DB::table('settings')
        ->where('group', 'dataintegration')
        ->where('name', 'influxdb_v2_token')
        ->update(['payload' => json_encode($token)]);
}

function runEncryptInfluxdbV2TokenMigration(): void
{
    $migration = require database_path('settings/2026_12_30_131519_encrypt_influxdb_v2_token.php');

    $migration->up();
}

it('encrypts an existing plain text InfluxDB v2 token', function () {
    storePlainTextInfluxdbV2Token('existing-token');

    runEncryptInfluxdbV2TokenMigration();

    $storedPayload = DB::table('settings')
        ->where('group', 'dataintegration')
        ->where('name', 'influxdb_v2_token')
        ->value('payload');

    expect($storedPayload)->not->toContain('existing-token')
        ->and(app(DataIntegrationSettings::class)->influxdb_v2_token)->toBe('existing-token');
});

it('clears cached settings that still hold the plain text token', function () {
    config([
        'settings.cache.enabled' => true,
        'settings.cache.store' => 'array',
    ]);

    storePlainTextInfluxdbV2Token('existing-token');

    $cacheKey = 'settings.'.DataIntegrationSettings::class;

    Cache::store('array')->put($cacheKey, 'stale-settings');

    runEncryptInfluxdbV2TokenMigration();

    expect(Cache::store('array')->has($cacheKey))->toBeFalse();
});
