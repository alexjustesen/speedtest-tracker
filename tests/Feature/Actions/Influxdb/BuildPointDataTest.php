<?php

use App\Actions\Influxdb\BuildPointData;
use App\Enums\ResultService;
use App\Enums\ResultStatus;
use App\Models\Result;

it('builds the speedtest line protocol shared by the InfluxDB integrations', function () {
    config(['app.name' => 'Speedtest Tracker']);

    $result = Result::factory()->create([
        'service' => ResultService::Ookla,
        'status' => ResultStatus::Completed,
        'scheduled' => true,
        'healthy' => true,
        'ping' => 19.133,
        'download' => 115625000,
        'upload' => 113750000,
        'download_bytes' => 230789788,
        'upload_bytes' => 124297377,
        'data' => [
            'isp' => 'Speedtest Communications',
            'ping' => ['jitter' => 1.878, 'latency' => 19.133],
            'server' => ['id' => 1234, 'name' => 'Speedtest', 'country' => 'United States', 'location' => 'New York City, NY'],
            'download' => ['elapsed' => 14301, 'latency' => ['iqm' => 104.125, 'low' => 23.72, 'high' => 269.563, 'jitter' => 13.447]],
            'upload' => ['elapsed' => 9628, 'latency' => ['iqm' => 341.111, 'low' => 16.663, 'high' => 529.86, 'jitter' => 37.587]],
            'interface' => ['externalIp' => '127.0.0.1'],
            'packetLoss' => 0,
        ],
        'created_at' => '2026-01-01 00:00:00',
    ]);

    $lineProtocol = BuildPointData::run($result)->toLineProtocol();

    expect($lineProtocol)->toBe(
        'speedtest,app_name=Speedtest\ Tracker,external_ip=127.0.0.1,healthy=true,id='.$result->id
        .',isp=Speedtest\ Communications,result_id='.$result->id
        .',scheduled=true,server_country=United\ States,server_id=1234,server_location=New\ York\ City\,\ NY'
        .',server_name=Speedtest,service=ookla,status=completed'
        .' download=115625000i,download_bits=925000000i,download_elapsed=14301,download_jitter=13.447'
        .',download_latency_avg=104.125,download_latency_high=269.563,download_latency_low=23.72'
        .',downloaded_bytes=230789788,packet_loss=0,ping=19.133,ping_jitter=1.878'
        .',upload=113750000i,upload_bits=910000000i,upload_elapsed=9628,upload_jitter=37.587'
        .',upload_latency_avg=341.111,upload_latency_high=529.86,upload_latency_low=16.663'
        .',uploaded_bytes=124297377'
        .' '.$result->created_at->timestamp
    );
});
