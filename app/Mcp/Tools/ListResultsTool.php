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

#[Name('list-results')]
#[Title('List Results')]
#[Description('List speed test results with optional filters, sorting and pagination. Newest results are returned first by default.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListResultsTool extends ReadOnlyTool
{
    use InteractsWithResults;

    /**
     * The fields results can be sorted by.
     *
     * @var array<int, string>
     */
    private const SORTABLE_FIELDS = ['ping', 'download', 'upload', 'created_at', 'updated_at'];

    private const DEFAULT_LIMIT = 25;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            ...$this->resultFilterRules(),
            ...$this->rawDataRules(),
            'sort' => ['sometimes', 'string', 'in:'.implode(',', $this->sortOptions())],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.$this->maxLimit()],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $sort = $validated['sort'] ?? '-created_at';

        $results = $this->applyResultFilters(Result::query(), $validated)
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy('id', str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->paginate(
                perPage: $validated['limit'] ?? self::DEFAULT_LIMIT,
                page: $validated['page'] ?? 1,
            );

        $includeRawData = (bool) ($validated['include_raw_data'] ?? false);

        return Response::structured([
            'results' => $results->getCollection()
                ->map(fn (Result $result): array => $this->formatResult($result, $includeRawData))
                ->all(),
            'pagination' => [
                'page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'last_page' => $results->lastPage(),
                'total' => $results->total(),
            ],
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
            'sort' => $schema->string()
                ->enum($this->sortOptions())
                ->default('-created_at')
                ->description('The field to sort by. Prefix with "-" for descending order.'),
            'limit' => $schema->integer()
                ->min(1)
                ->max($this->maxLimit())
                ->default(self::DEFAULT_LIMIT)
                ->description('The number of results per page.'),
            'page' => $schema->integer()
                ->min(1)
                ->default(1)
                ->description('The page of results to return.'),
        ];
    }

    /**
     * The accepted sort values, ascending and descending for each sortable field.
     *
     * @return array<int, string>
     */
    private function sortOptions(): array
    {
        return collect(self::SORTABLE_FIELDS)
            ->flatMap(fn (string $field): array => [$field, '-'.$field])
            ->all();
    }

    /**
     * The maximum page size, shared with the REST API.
     */
    private function maxLimit(): int
    {
        return (int) config('json-api-paginate.max_results');
    }
}
