<?php

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

abstract class ReadOnlyTool extends Tool
{
    /**
     * The API token abilities required to list and call the tool.
     *
     * @var array<int, string>
     */
    protected array $abilities = ['mcp:read'];

    /**
     * Only register the tool when the request's API token has every required ability,
     * which hides it from the tool list and rejects calls to it otherwise.
     */
    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        if ($user === null) {
            return false;
        }

        foreach ($this->abilities as $ability) {
            if ($user->tokenCant($ability)) {
                return false;
            }
        }

        return true;
    }
}
