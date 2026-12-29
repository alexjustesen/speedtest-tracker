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

#[Name('get-result')]
#[Title('Get Result')]
#[Description('Get a single speed test result by its ID.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetResultTool extends ReadOnlyTool
{
    use InteractsWithResults;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            ...$this->rawDataRules(),
        ]);

        $result = Result::find($validated['id']);

        if ($result === null) {
            return Response::error("Result {$validated['id']} was not found.");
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
            'id' => $schema->integer()
                ->min(1)
                ->description('The ID of the result.')
                ->required(),
            ...$this->rawDataSchema($schema),
        ];
    }
}
