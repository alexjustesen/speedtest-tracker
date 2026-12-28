<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

test('list servers returns the mapped Ookla servers', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.speedtest.net/api/js/servers*' => Http::response([
            ['id' => '1234', 'host' => 'speedtest.example.com:8080', 'sponsor' => 'Example ISP', 'name' => 'Springfield', 'country' => 'United States'],
        ]),
    ]);
    Sanctum::actingAs(User::factory()->create(), ['ookla:list-servers']);

    $response = $this->getJson('/api/v1/ookla/list-servers');

    $response->assertOk()
        ->assertExactJson([
            'data' => [
                ['id' => '1234', 'host' => 'speedtest.example.com:8080', 'name' => 'Example ISP', 'location' => 'Springfield', 'country' => 'United States'],
            ],
            'message' => 'Speedtest servers fetched successfully.',
        ]);
});

test('list servers keeps the data key when there are no servers', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://www.speedtest.net/api/js/servers*' => Http::response([]),
    ]);
    Sanctum::actingAs(User::factory()->create(), ['ookla:list-servers']);

    $response = $this->getJson('/api/v1/ookla/list-servers');

    $response->assertOk()
        ->assertExactJson([
            'data' => [],
            'message' => 'Speedtest servers fetched successfully.',
        ]);
});

test('list servers returns a 403 without data for a token without the ookla:list-servers ability', function () {
    Http::preventStrayRequests();
    Sanctum::actingAs(User::factory()->create(), []);

    $response = $this->getJson('/api/v1/ookla/list-servers');

    $response->assertForbidden()
        ->assertExactJson([
            'message' => 'You do not have permission to view speedtest servers.',
        ]);
});
