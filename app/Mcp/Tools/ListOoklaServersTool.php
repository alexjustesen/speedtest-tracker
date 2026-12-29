<?php

namespace App\Mcp\Tools;

use App\Actions\GetOoklaSpeedtestServers;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-ookla-servers')]
#[Title('List Ookla Servers')]
#[Description('List the Ookla speed test servers near this Speedtest Tracker instance. This calls the Ookla API.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld]
class ListOoklaServersTool extends ReadOnlyTool
{
    /**
     * The API token abilities required to list and call the tool.
     *
     * @var array<int, string>
     */
    protected array $abilities = ['mcp:read', 'ookla:list-servers'];

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        return Response::structured([
            'servers' => GetOoklaSpeedtestServers::forApi(),
        ]);
    }
}
