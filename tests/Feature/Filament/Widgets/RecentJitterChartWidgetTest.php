<?php

use App\Enums\ResultStatus;
use App\Filament\Widgets\RecentJitterChartWidget;
use App\Models\Result;
use Livewire\Livewire;

it('charts jitter values from the result data and null when a value is missing', function () {
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'data' => [
            'download' => ['latency' => ['jitter' => 13.447]],
            'upload' => ['latency' => ['jitter' => 37.587]],
            'ping' => ['jitter' => 1.878],
        ],
        'created_at' => now()->subHours(2),
    ]);
    Result::factory()->create([
        'status' => ResultStatus::Completed,
        'data' => [],
        'created_at' => now()->subHour(),
    ]);

    Livewire::test(RecentJitterChartWidget::class)
        ->assertSee('[13.447,null]', false)
        ->assertSee('[37.587,null]', false)
        ->assertSee('[1.878,null]', false);
});
