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

dataset('failed result charts', [
    'download' => [RecentDownloadChartWidget::class, ['[80,0]', '[80,80]'], true],
    'upload' => [RecentUploadChartWidget::class, ['[40,0]', '[40,40]'], true],
    'ping' => [RecentPingChartWidget::class, ['[20,0]', '[20,20]'], true],
    'download latency' => [RecentDownloadLatencyChartWidget::class, ['[10,0]', '[30,0]', '[5,0]'], false],
    'upload latency' => [RecentUploadLatencyChartWidget::class, ['[15,0]', '[35,0]', '[8,0]'], false],
    'jitter' => [RecentJitterChartWidget::class, ['[2,0]', '[3,0]', '[4,0]'], false],
]);

it('includes failed tests without including them in the average', function (string $widget, array $expected, bool $hasAverage) {
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'download' => 10000000,
        'upload' => 5000000,
        'ping' => 20,
        'data' => [
            'download' => ['latency' => ['iqm' => 10, 'high' => 30, 'low' => 5, 'jitter' => 2]],
            'upload' => ['latency' => ['iqm' => 15, 'high' => 35, 'low' => 8, 'jitter' => 3]],
            'ping' => ['jitter' => 4],
        ],
        'created_at' => now()->subHours(2),
    ]);

    Result::factory()->create([
        'status' => ResultStatus::Failed,
        'download' => null,
        'upload' => null,
        'ping' => null,
        'data' => [],
        'created_at' => now()->subHour(),
    ]);

    Result::factory()->create([
        'status' => ResultStatus::Running,
        'created_at' => now()->subMinutes(30),
    ]);

    $chart = Livewire::test($widget, ['filter' => '24h']);

    foreach ($expected as $series) {
        $chart->assertSee($series, false);
    }
})->with('failed result charts');

it('charts failed-only periods without an average when there are no completed tests', function (string $widget, array $expected, bool $hasAverage) {
    foreach ([2, 1] as $hours) {
        Result::factory()->create([
            'status' => ResultStatus::Failed,
            'download' => null,
            'upload' => null,
            'ping' => null,
            'data' => [],
            'created_at' => now()->subHours($hours),
        ]);
    }

    $chart = Livewire::test($widget, ['filter' => '24h'])
        ->assertSee('[0,0]', false);

    if ($hasAverage) {
        $chart->assertSee('[null,null]', false);
    }
})->with('failed result charts');
