<?php

namespace App\Jobs\Influxdb\v3;

use App\Actions\Influxdb\BuildPointData;
use App\Actions\Influxdb\v3\WritePoints;
use App\Models\Result;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Throwable;

class WriteResult implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Result $result,
    ) {}

    /**
     * Calculate the number of seconds to wait before retrying the job.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    /**
     * Execute the job.
     *
     * Connection failures and server errors are rethrown so the job is retried,
     * client errors such as an invalid token or database fail immediately.
     */
    public function handle(): void
    {
        try {
            WritePoints::run(BuildPointData::run($this->result));
        } catch (RequestException $e) {
            if ($this->isRetryable($e)) {
                throw $e;
            }

            $this->fail($e);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to write to InfluxDB v3.', [
            'error' => $exception?->getMessage(),
            'result_id' => $this->result->id,
        ]);
    }

    private function isRetryable(RequestException $exception): bool
    {
        return $exception->response->serverError()
            || $exception->response->tooManyRequests();
    }
}
