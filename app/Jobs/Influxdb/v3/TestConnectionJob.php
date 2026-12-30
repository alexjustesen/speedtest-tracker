<?php

namespace App\Jobs\Influxdb\v3;

use App\Actions\Influxdb\v3\WritePoints;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use InfluxDB2\Point;

class TestConnectionJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public User $user,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $point = Point::measurement('speedtest')
            ->addTag('service', 'faker')
            ->addField('download', (int) 420)
            ->addField('upload', (int) 69)
            ->addField('ping', (float) 4.321)
            ->time(time());

        try {
            WritePoints::run($point);
        } catch (ConnectionException|RequestException $e) {
            Log::error('Failed to write test data to InfluxDB v3.', [
                'error' => $e->getMessage(),
            ]);

            Notification::make()
                ->title(__('settings/data_integration.influxdb_test_failed'))
                ->body(__('settings/data_integration.influxdb_test_failed_body'))
                ->danger()
                ->sendToDatabase($this->user);

            return;
        }

        Notification::make()
            ->title(__('settings/data_integration.influxdb_test_success'))
            ->body(__('settings/data_integration.influxdb_test_success_body'))
            ->success()
            ->sendToDatabase($this->user);
    }
}
