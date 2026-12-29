<?php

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
