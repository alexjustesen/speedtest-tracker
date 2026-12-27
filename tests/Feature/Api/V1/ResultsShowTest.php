<?php

use App\Models\Result;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('show returns the result for an existing ID', function () {
    Sanctum::actingAs(User::factory()->create(), ['results:read']);
    $result = Result::factory()->create();

    $response = $this->getJson("/api/v1/results/{$result->id}");

    $response->assertOk()
        ->assertJsonPath('data.id', $result->id);
});

test('show returns a 404 for an ID that does not exist', function () {
    Sanctum::actingAs(User::factory()->create(), ['results:read']);

    $response = $this->getJson('/api/v1/results/999999');

    $response->assertNotFound()
        ->assertJsonPath('message', 'Result not found.');
});

test('show returns a 404 for an ID that is not a positive integer', function (string $id) {
    Sanctum::actingAs(User::factory()->create(), ['results:read']);
    Result::factory()->createMany([['id' => 1], ['id' => 7], ['id' => 1000]]);

    $response = $this->getJson("/api/v1/results/{$id}");

    $response->assertNotFound()
        ->assertJsonPath('message', 'Result not found.');
})->with([
    'non-numeric' => 'abc',
    'decimal' => '1.5',
    'negative' => '-1',
    'zero' => '0',
    'exponent' => '1e3',
    'leading zeros' => '007',
    'beyond integer range' => '99999999999999999999',
]);

test('show returns a 403 for a token without the results:read ability, even with an invalid ID', function () {
    Sanctum::actingAs(User::factory()->create(), []);

    $response = $this->getJson('/api/v1/results/abc');

    $response->assertForbidden();
});
