<?php

namespace App\Jobs\Influxdb\v3;

use App\Actions\Influxdb\BuildPointData;
use App\Actions\Influxdb\v3\WritePoints;
use App\Enums\ResultStatus;
use App\Models\Result;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class BulkWriteResults implements ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 120;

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
        try {
            Result::query()
                ->where('status', '=', ResultStatus::Completed)
                ->chunkById(500, function (Collection $results): void {
                    WritePoints::run(
                        $results->map(fn (Result $result) => BuildPointData::run($result))->all(),
                    );
                });
        } catch (ConnectionException|RequestException $e) {
            Log::error('Failed to bulk write to InfluxDB v3.', [
                'error' => $e->getMessage(),
            ]);

            Notification::make()
                ->title(__('settings/data_integration.influxdb_bulk_write_failed'))
                ->body(__('settings/data_integration.influxdb_bulk_write_failed_body'))
                ->danger()
                ->sendToDatabase($this->user);

            $this->fail($e);

            return;
        }

        Notification::make()
            ->title(__('settings/data_integration.influxdb_bulk_write_success'))
            ->body(__('settings/data_integration.influxdb_bulk_write_success_body'))
            ->success()
            ->sendToDatabase($this->user);
    }
}
