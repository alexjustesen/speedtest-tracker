<?php

use App\Enums\ResultStatus;
use App\Filament\Widgets\RecentUploadLatencyChartWidget;
use App\Models\Result;
use Livewire\Livewire;

it('charts upload latency values from the result data and null when a value is missing', function () {
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'data' => ['upload' => ['latency' => ['iqm' => 341.111, 'high' => 529.86, 'low' => 16.663]]],
        'created_at' => now()->subHours(2),
    ]);
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'data' => [],
        'created_at' => now()->subHour(),
    ]);

    Livewire::test(RecentUploadLatencyChartWidget::class)
        ->assertSee('[341.111,null]', false)
        ->assertSee('[529.86,null]', false)
        ->assertSee('[16.663,null]', false);
});
