<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('dataintegration.influxdb_v3_enabled', false);
        $this->migrator->add('dataintegration.influxdb_v3_url', null);
        $this->migrator->add('dataintegration.influxdb_v3_database', 'speedtest_tracker');
        $this->migrator->addEncrypted('dataintegration.influxdb_v3_token', null);
        $this->migrator->add('dataintegration.influxdb_v3_verify_ssl', true);
    }
};
