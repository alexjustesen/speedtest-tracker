<?php

use App\Enums\ResultStatus;
use App\Filament\Widgets\RecentDownloadLatencyChartWidget;
use App\Models\Result;
use Livewire\Livewire;

it('charts download latency values from the result data and null when a value is missing', function () {
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'data' => ['download' => ['latency' => ['iqm' => 104.125, 'high' => 269.563, 'low' => 23.72]]],
        'created_at' => now()->subHours(2),
    ]);
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'data' => [],
        'created_at' => now()->subHour(),
    ]);

    Livewire::test(RecentDownloadLatencyChartWidget::class)
        ->assertSee('[104.125,null]', false)
        ->assertSee('[269.563,null]', false)
        ->assertSee('[23.72,null]', false);
});
