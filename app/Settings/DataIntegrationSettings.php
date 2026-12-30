<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class DataIntegrationSettings extends Settings
{
    public bool $influxdb_v2_enabled;

    public ?string $influxdb_v2_url;

    public ?string $influxdb_v2_org;

    public string $influxdb_v2_bucket;

    public ?string $influxdb_v2_token;

    public bool $influxdb_v2_verify_ssl;

    public bool $influxdb_v3_enabled;

    public ?string $influxdb_v3_url;

    public string $influxdb_v3_database;

    public ?string $influxdb_v3_token;

    public bool $influxdb_v3_verify_ssl;

    public bool $prometheus_enabled;

    public array $prometheus_allowed_ips = [];

    public static function group(): string
    {
        return 'dataintegration';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'influxdb_v2_token',
            'influxdb_v3_token',
        ];
    }
}
