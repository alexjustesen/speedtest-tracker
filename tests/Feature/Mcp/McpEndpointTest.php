<?php

use App\Models\User;

/**
 * Send a JSON-RPC tools/list request to the MCP endpoint.
 *
 * @param  array<string, string>  $headers
 */
function listMcpTools(array $headers = [], array $server = []): Illuminate\Testing\TestResponse
{
    return test()
        ->withServerVariables($server)
        ->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ], $headers);
}

it('returns 401 with a WWW-Authenticate header when no token is provided', function () {
    $response = listMcpTools();

    $response->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", error="invalid_token"');
});

it('returns a JSON 401 instead of redirecting to the login page when the client does not ask for JSON', function () {
    $response = $this->post('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Accept' => 'text/event-stream']);

    $response->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
});

it('returns 401 when the token has expired', function () {
    $token = User::factory()->create()->createToken('mcp', ['mcp:read'], now()->subMinute());

    $response = listMcpTools(['Authorization' => 'Bearer '.$token->plainTextToken]);

    $response->assertUnauthorized();
});

it('returns 403 when the token does not have the mcp:read ability', function () {
    $token = User::factory()->create()->createToken('api', ['results:read']);

    $response = listMcpTools(['Authorization' => 'Bearer '.$token->plainTextToken]);

    $response->assertForbidden();
});

it('returns 403 for a client outside the allowed IP addresses', function () {
    config(['speedtest.allowed_ips' => '10.0.0.1']);
    $token = User::factory()->create()->createToken('mcp', ['mcp:read']);

    $response = listMcpTools(['Authorization' => 'Bearer '.$token->plainTextToken], ['REMOTE_ADDR' => '192.168.2.1']);

    $response->assertForbidden();
});

it('lists the read-only result tools for a token with the mcp:read ability', function () {
    $token = User::factory()->create()->createToken('mcp', ['mcp:read']);

    $response = listMcpTools(['Authorization' => 'Bearer '.$token->plainTextToken]);

    $response->assertOk();
    expect(collect($response->json('result.tools'))->pluck('name')->all())
        ->toEqualCanonicalizing(['get-latest-result', 'get-result', 'list-results', 'get-stats']);
});

it('lists the Ookla servers tool when the token also has the ookla:list-servers ability', function () {
    $token = User::factory()->create()->createToken('mcp', ['mcp:read', 'ookla:list-servers']);

    $response = listMcpTools(['Authorization' => 'Bearer '.$token->plainTextToken]);

    $response->assertOk();
    expect(collect($response->json('result.tools'))->pluck('name')->all())
        ->toContain('list-ookla-servers');
});

it('marks every tool as read-only', function () {
    $token = User::factory()->create()->createToken('mcp', ['mcp:read', 'ookla:list-servers']);

    $response = listMcpTools(['Authorization' => 'Bearer '.$token->plainTextToken]);

    $response->assertOk();
    expect(collect($response->json('result.tools'))->pluck('annotations.readOnlyHint')->all())
        ->toHaveCount(5)
        ->each->toBeTrue();
});
