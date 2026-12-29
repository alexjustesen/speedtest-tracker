<?php

use App\Enums\ResultStatus;
use App\Filament\Widgets\RecentDownloadChartWidget;
use App\Filament\Widgets\RecentDownloadLatencyChartWidget;
use App\Filament\Widgets\RecentJitterChartWidget;
use App\Filament\Widgets\RecentPingChartWidget;
use App\Filament\Widgets\RecentUploadChartWidget;
use App\Filament\Widgets\RecentUploadLatencyChartWidget;
use App\Models\Result;
use Livewire\Livewire;

use function Pest\Laravel\travelTo;

dataset('chart widgets', [
    'download' => RecentDownloadChartWidget::class,
    'download latency' => RecentDownloadLatencyChartWidget::class,
    'jitter' => RecentJitterChartWidget::class,
    'ping' => RecentPingChartWidget::class,
    'upload' => RecentUploadChartWidget::class,
    'upload latency' => RecentUploadLatencyChartWidget::class,
]);

beforeEach(function () {
    config([
        'app.chart_datetime_format' => 'Y-m-d H:i',
        'app.display_timezone' => 'UTC',
    ]);

    travelTo('2026-06-15 12:00:00');
});

it('only charts the last 24 hours when the filter is not supported', function (string $widget) {
    config(['speedtest.default_chart_range' => '24h']);

    Result::factory()->create(['status' => ResultStatus::Completed, 'created_at' => '2026-06-15 11:00:00']);
    Result::factory()->create(['status' => ResultStatus::Completed, 'created_at' => '2026-04-15 11:00:00']);

    Livewire::test($widget, ['filter' => 'all'])
        ->assertSet('filter', '24h')
        ->assertSee('2026-06-15 11:00')
        ->assertDontSee('2026-04-15 11:00');
})->with('chart widgets');

it('falls back to the configured default range when the filter is changed to an unsupported value', function (string $widget) {
    config(['speedtest.default_chart_range' => 'week']);

    Livewire::test($widget)
        ->set('filter', 'all')
        ->assertSet('filter', 'week');
})->with('chart widgets');

it('falls back to the last 24 hours when the configured default range is not supported', function (string $widget) {
    config(['speedtest.default_chart_range' => 'forever']);

    Livewire::test($widget)
        ->assertSet('filter', '24h');
})->with('chart widgets');

it('charts results within the selected range', function (string $widget, string $filter, string $insideRange, string $outsideRange) {
    Result::factory()->create(['status' => ResultStatus::Completed, 'created_at' => $insideRange]);
    Result::factory()->create(['status' => ResultStatus::Completed, 'created_at' => $outsideRange]);

    Livewire::test($widget, ['filter' => $filter])
        ->assertSet('filter', $filter)
        ->assertSee(substr($insideRange, 0, 16))
        ->assertDontSee(substr($outsideRange, 0, 16));
})->with('chart widgets')->with([
    'week' => ['week', '2026-06-10 12:00:00', '2026-06-01 12:00:00'],
    'month' => ['month', '2026-05-20 12:00:00', '2026-05-01 12:00:00'],
]);
