<?php

use App\Http\Middleware\AllowedIpAddressesMiddleware;
use App\Mcp\Servers\SpeedtestTrackerServer;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

/**
 * Read-only MCP server, authenticated with an API token that has the mcp:read ability.
 */
Mcp::web('/mcp', SpeedtestTrackerServer::class)
    ->middleware([
        AllowedIpAddressesMiddleware::class,
        'auth:sanctum',
        CheckAbilities::class.':mcp:read',
        'throttle:api',
    ])
    ->name('mcp');
