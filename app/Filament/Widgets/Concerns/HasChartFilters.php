<?php

namespace App\Filament\Widgets\Concerns;

use Carbon\CarbonInterface;

trait HasChartFilters
{
    public function mount(): void
    {
        $this->filter = $this->resolveFilter($this->filter ?? config('speedtest.default_chart_range'));

        parent::mount();
    }

    public function updatedFilter(): void
    {
        $this->filter = $this->resolveFilter($this->filter);
    }

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '24h' => __('general.last_24h'),
            'week' => __('general.last_week'),
            'month' => __('general.last_month'),
        ];
    }

    /**
     * Get the earliest result timestamp to include for the current filter.
     */
    protected function getFilterStartDate(): CarbonInterface
    {
        return match ($this->filter) {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            default => now()->subDay(),
        };
    }

    /**
     * Resolve a filter to a supported value, falling back to the configured default and then to the last 24 hours.
     */
    protected function resolveFilter(mixed $filter): string
    {
        $filters = $this->getFilters();

        if (is_string($filter) && array_key_exists($filter, $filters)) {
            return $filter;
        }

        $defaultFilter = config('speedtest.default_chart_range');

        if (is_string($defaultFilter) && array_key_exists($defaultFilter, $filters)) {
            return $defaultFilter;
        }

        return '24h';
    }
}
