<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('run returns a 422 with validation errors for a non-integer server_id', function () {
    Sanctum::actingAs(User::factory()->create(), ['speedtests:run']);

    $response = $this->postJson('/api/v1/speedtests/run', ['server_id' => 'abc']);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'Validation failed.')
        ->assertJsonValidationErrors(['server_id' => 'must be an integer'])
        ->assertJsonMissingPath('data');

    $this->assertDatabaseEmpty('results');
});
