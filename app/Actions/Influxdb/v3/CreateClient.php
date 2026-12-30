<?php

namespace App\Actions\Influxdb\v3;

use App\Settings\DataIntegrationSettings;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Lorisleiva\Actions\Concerns\AsAction;

class CreateClient
{
    use AsAction;

    /**
     * Create an HTTP client configured for the InfluxDB 3 write API.
     */
    public function handle(): PendingRequest
    {
        $settings = app(DataIntegrationSettings::class);

        return Http::baseUrl(rtrim((string) $settings->influxdb_v3_url, '/'))
            ->withToken((string) $settings->influxdb_v3_token)
            ->withQueryParameters([
                'db' => $settings->influxdb_v3_database,
                'precision' => 'second',
            ])
            ->withOptions([
                'verify' => $settings->influxdb_v3_verify_ssl,
            ])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(30);
    }
}
