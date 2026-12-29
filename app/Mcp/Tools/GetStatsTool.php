<?php

namespace App\Mcp\Tools;

use App\Http\Resources\V1\StatResource;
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

#[Name('get-stats')]
#[Title('Get Statistics')]
#[Description('Get the average, minimum and maximum ping, download and upload, and the number of results, over an optional date range.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetStatsTool extends ReadOnlyTool
{
    use InteractsWithResults;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate($this->dateRangeRules());

        $stats = $this->applyDateRange(Result::query(), $validated)
            ->selectRaw('count(*) as total_results')
            ->selectRaw('avg(ping) as avg_ping')
            ->selectRaw('avg(download) as avg_download')
            ->selectRaw('avg(upload) as avg_upload')
            ->selectRaw('min(ping) as min_ping')
            ->selectRaw('min(download) as min_download')
            ->selectRaw('min(upload) as min_upload')
            ->selectRaw('max(ping) as max_ping')
            ->selectRaw('max(download) as max_download')
            ->selectRaw('max(upload) as max_upload')
            ->first();

        if ((int) $stats->total_results === 0) {
            return Response::structured([
                'stats' => ['total_results' => 0],
            ]);
        }

        // Encoding through JSON resolves the conditional fields the same way the REST API does.
        return Response::structured([
            'stats' => json_decode(json_encode(new StatResource($stats)), true),
        ]);
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->dateRangeSchema($schema);
    }
}
