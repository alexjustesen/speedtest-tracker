<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithResults;
use App\Models\Result;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-latest-result')]
#[Title('Get Latest Result')]
#[Description('Get the most recent speed test result, optionally filtered. Use status "completed" for the last successful speed test.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetLatestResultTool extends ReadOnlyTool
{
    use InteractsWithResults;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            ...$this->resultFilterRules(),
            ...$this->rawDataRules(),
        ]);

        $result = $this->applyResultFilters(Result::query(), $validated)
            ->latest()
            ->latest('id')
            ->first();

        if ($result === null) {
            return Response::error('No results matched the given filters.');
        }

        return Response::structured([
            'result' => $this->formatResult($result, (bool) ($validated['include_raw_data'] ?? false)),
        ]);
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->resultFilterSchema($schema),
            ...$this->rawDataSchema($schema),
        ];
    }
}
