<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->encrypt('dataintegration.influxdb_v2_token');

        $this->clearCachedSettings();
    }

    /**
     * Cached settings still hold the plain text token, which can no longer be
     * decrypted once the property is marked as encrypted.
     */
    private function clearCachedSettings(): void
    {
        foreach (app(SettingsCacheFactory::class)->all() as $settingsCache) {
            if ($settingsCache->isEnabled()) {
                $settingsCache->clear();
            }
        }
    }
};
