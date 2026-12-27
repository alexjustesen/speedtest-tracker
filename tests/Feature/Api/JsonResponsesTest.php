<?php

test('an unauthenticated API request without an Accept header returns a 401 JSON response', function () {
    $response = $this->get('/api/v1/results');

    $response->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
});

test('an unknown API route without an Accept header returns a 404 JSON response', function () {
    $response = $this->get('/api/v1/does-not-exist');

    $response->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['message']);
});

test('an unauthenticated web request is still redirected to the login page', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});
