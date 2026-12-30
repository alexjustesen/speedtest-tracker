<?php

namespace App\Filament\Widgets;

use App\Enums\ResultStatus;
use App\Filament\Widgets\Concerns\HasChartFilters;
use App\Models\Result;
use Filament\Widgets\ChartWidget;

class RecentJitterChartWidget extends ChartWidget
{
    use HasChartFilters;

    protected ?string $heading = null;

    public function getHeading(): ?string
    {
        return __('general.jitter');
    }

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '250px';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $results = Result::query()
            ->select([
                'id',
                'status',
                'created_at',
                'data->download->latency->jitter as jitter_download',
                'data->upload->latency->jitter as jitter_upload',
                'data->ping->jitter as jitter_ping',
            ])
            ->withCasts([
                'jitter_download' => 'float',
                'jitter_upload' => 'float',
                'jitter_ping' => 'float',
            ])
            ->whereIn('status', [ResultStatus::Completed, ResultStatus::Failed])
            ->where('created_at', '>=', $this->getFilterStartDate())
            ->orderBy('created_at')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => __('general.download_ms'),
                    'data' => $results->map(fn ($item) => $item->jitter_download ?? ($item->status === ResultStatus::Failed ? 0 : null)),
                    'borderColor' => 'rgba(14, 165, 233)',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.1)',
                    'pointBackgroundColor' => 'rgba(14, 165, 233)',
                    'fill' => true,
                    'cubicInterpolationMode' => 'monotone',
                    'tension' => 0.4,
                    'pointRadius' => count($results) <= 24 ? 3 : 0,
                ],
                [
                    'label' => __('general.upload_ms'),
                    'data' => $results->map(fn ($item) => $item->jitter_upload ?? ($item->status === ResultStatus::Failed ? 0 : null)),
                    'borderColor' => 'rgba(139, 92, 246)',
                    'backgroundColor' => 'rgba(139, 92, 246, 0.1)',
                    'pointBackgroundColor' => 'rgba(139, 92, 246)',
                    'fill' => true,
                    'cubicInterpolationMode' => 'monotone',
                    'tension' => 0.4,
                    'pointRadius' => count($results) <= 24 ? 3 : 0,
                ],
                [
                    'label' => __('general.ping_ms_label'),
                    'data' => $results->map(fn ($item) => $item->jitter_ping ?? ($item->status === ResultStatus::Failed ? 0 : null)),
                    'borderColor' => 'rgba(16, 185, 129)',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'pointBackgroundColor' => 'rgba(16, 185, 129)',
                    'fill' => true,
                    'cubicInterpolationMode' => 'monotone',
                    'tension' => 0.4,
                    'pointRadius' => count($results) <= 24 ? 3 : 0,
                ],
            ],
            'labels' => $results->map(fn ($item) => $item->created_at->timezone(config('app.display_timezone'))->format(config('app.chart_datetime_format'))),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                ],
                'tooltip' => [
                    'enabled' => true,
                    'mode' => 'index',
                    'intersect' => false,
                    'position' => 'nearest',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => config('app.chart_begin_at_zero'),
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
