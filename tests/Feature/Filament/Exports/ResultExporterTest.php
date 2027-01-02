<?php

use App\Enums\ResultStatus;
use App\Filament\Exports\ResultExporter;
use App\Models\Result;

it('escapes formula-leading characters in comments', function (string $comment) {
    $result = Result::factory()->create(['comments' => $comment]);

    $row = ResultExporter::test(['comments' => 'Comments'])->export($result);

    expect($row)->toBe(["'".$comment]);
})->with([
    'equals' => '=HYPERLINK("https://attacker.example","click")',
    'plus' => '+1+1',
    'minus' => '-1+1',
    'at' => '@SUM(1,1)',
    'tab' => "\t=1+1",
    'carriage return' => "\r=1+1",
]);

it('leaves plain comments unchanged', function () {
    $result = Result::factory()->create(['comments' => 'Router rebooted before this test']);

    $row = ResultExporter::test(['comments' => 'Comments'])->export($result);

    expect($row)->toBe(['Router rebooted before this test']);
});

it('escapes formula-leading characters in generated data columns', function () {
    $result = Result::factory()->create([
        'data' => ['isp' => '=HYPERLINK("https://attacker.example","click")', 'packetLoss' => -5],
    ]);

    $row = ResultExporter::test(['isp' => 'Isp', 'packetLoss' => 'PacketLoss'])->export($result);

    expect($row)->toBe(['\'=HYPERLINK("https://attacker.example","click")', '-5']);
});

it('has columns for the data of both completed and failed results', function (array $statuses) {
    $data = [
        'completed' => ['ping' => ['latency' => 19.133], 'download' => ['bandwidth' => 115625000]],
        'failed' => ['type' => 'log', 'level' => 'error', 'message' => 'Could not connect.'],
    ];

    foreach ($statuses as $status) {
        Result::factory()->create(['status' => $status, 'data' => $data[$status->value]]);
    }

    $columns = array_map(fn ($column) => $column->getName(), ResultExporter::getColumns());

    expect($columns)->toContain('ping_latency', 'download_bandwidth', 'message');
})->with([
    'failed first' => [[ResultStatus::Failed, ResultStatus::Completed]],
    'completed first' => [[ResultStatus::Completed, ResultStatus::Failed]],
]);
