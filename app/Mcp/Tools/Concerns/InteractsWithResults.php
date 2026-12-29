<?php

namespace App\Mcp\Tools\Concerns;

use App\Enums\ResultStatus;
use App\Http\Resources\V1\ResultResource;
use App\Models\Result;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

trait InteractsWithResults
{
    /**
     * Megabits per second are converted to the stored bytes per second.
     */
    private const BYTES_PER_SECOND_PER_MBPS = 125_000;

    /**
     * Input schema for the result filters.
     *
     * @return array<string, Type>
     */
    protected function resultFilterSchema(JsonSchema $schema): array
    {
        return [
            ...$this->dateRangeSchema($schema),
            'status' => $schema->string()
                ->enum(array_column(ResultStatus::cases(), 'value'))
                ->description('Only include results with this status. Use "completed" for successful speed tests.'),
            'healthy' => $schema->boolean()
                ->description('Only include results that passed (true) or failed (false) the configured thresholds.'),
            'scheduled' => $schema->boolean()
                ->description('Only include results started by the schedule (true) or manually (false).'),
            'min_ping' => $schema->number()->min(0)->description('Minimum ping in milliseconds.'),
            'max_ping' => $schema->number()->min(0)->description('Maximum ping in milliseconds.'),
            'min_download_mbps' => $schema->number()->min(0)->description('Minimum download speed in megabits per second.'),
            'max_download_mbps' => $schema->number()->min(0)->description('Maximum download speed in megabits per second.'),
            'min_upload_mbps' => $schema->number()->min(0)->description('Minimum upload speed in megabits per second.'),
            'max_upload_mbps' => $schema->number()->min(0)->description('Maximum upload speed in megabits per second.'),
        ];
    }

    /**
     * Input schema for the date range filters.
     *
     * @return array<string, Type>
     */
    protected function dateRangeSchema(JsonSchema $schema): array
    {
        return [
            'start_at' => $schema->string()
                ->description('Only include results created at or after this date or date-time, for example "2026-01-01" or "2026-01-01 08:00:00".'),
            'end_at' => $schema->string()
                ->description('Only include results created at or before this date or date-time. A date without a time includes the whole day.'),
        ];
    }

    /**
     * Input schema for the raw data toggle.
     *
     * @return array<string, Type>
     */
    protected function rawDataSchema(JsonSchema $schema): array
    {
        return [
            'include_raw_data' => $schema->boolean()
                ->default(false)
                ->description('Include the raw speed test output, which contains the ISP, server and network interface details such as IP addresses.'),
        ];
    }

    /**
     * Validation rules for the result filters.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function resultFilterRules(): array
    {
        return [
            ...$this->dateRangeRules(),
            'status' => ['sometimes', Rule::enum(ResultStatus::class)],
            'healthy' => ['sometimes', 'boolean'],
            'scheduled' => ['sometimes', 'boolean'],
            'min_ping' => ['sometimes', 'numeric', 'min:0'],
            'max_ping' => ['sometimes', 'numeric', 'min:0'],
            'min_download_mbps' => ['sometimes', 'numeric', 'min:0'],
            'max_download_mbps' => ['sometimes', 'numeric', 'min:0'],
            'min_upload_mbps' => ['sometimes', 'numeric', 'min:0'],
            'max_upload_mbps' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    /**
     * Validation rules for the date range filters.
     *
     * @return array<string, array<int, string>>
     */
    protected function dateRangeRules(): array
    {
        return [
            'start_at' => ['sometimes', 'date'],
            'end_at' => ['sometimes', 'date'],
        ];
    }

    /**
     * Validation rules for the raw data toggle.
     *
     * @return array<string, array<int, string>>
     */
    protected function rawDataRules(): array
    {
        return [
            'include_raw_data' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Apply the validated result filters to the query.
     *
     * @param  Builder<Result>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Result>
     */
    protected function applyResultFilters(Builder $query, array $filters): Builder
    {
        $this->applyDateRange($query, $filters);

        foreach (['status', 'healthy', 'scheduled'] as $column) {
            if (array_key_exists($column, $filters)) {
                $query->where($column, $filters[$column]);
            }
        }

        $ranges = [
            'min_ping' => ['ping', '>=', 1],
            'max_ping' => ['ping', '<=', 1],
            'min_download_mbps' => ['download', '>=', self::BYTES_PER_SECOND_PER_MBPS],
            'max_download_mbps' => ['download', '<=', self::BYTES_PER_SECOND_PER_MBPS],
            'min_upload_mbps' => ['upload', '>=', self::BYTES_PER_SECOND_PER_MBPS],
            'max_upload_mbps' => ['upload', '<=', self::BYTES_PER_SECOND_PER_MBPS],
        ];

        foreach ($ranges as $filter => [$column, $operator, $multiplier]) {
            if (array_key_exists($filter, $filters)) {
                $query->where($column, $operator, $filters[$filter] * $multiplier);
            }
        }

        return $query;
    }

    /**
     * Apply the validated date range filters to the query. A date-only end includes the whole day,
     * matching the REST API.
     *
     * @param  Builder<Result>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Result>
     */
    protected function applyDateRange(Builder $query, array $filters): Builder
    {
        if (array_key_exists('start_at', $filters)) {
            $query->where('created_at', '>=', Carbon::parse($filters['start_at']));
        }

        if (array_key_exists('end_at', $filters)) {
            $endAt = Carbon::parse($filters['end_at']);

            if (! str_contains($filters['end_at'], ':')) {
                $endAt->endOfDay();
            }

            $query->where('created_at', '<=', $endAt);
        }

        return $query;
    }

    /**
     * Format a result with the REST API's fields, leaving out the raw speed test output unless requested.
     *
     * @return array<string, mixed>
     */
    protected function formatResult(Result $result, bool $includeRawData = false): array
    {
        // Encoding through JSON resolves enums and conditional fields the same way the REST API does.
        $formatted = json_decode(json_encode(new ResultResource($result)), true);

        return $includeRawData ? $formatted : Arr::except($formatted, 'data');
    }
}
