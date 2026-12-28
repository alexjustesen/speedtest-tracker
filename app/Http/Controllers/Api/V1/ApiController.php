<?php

namespace App\Http\Controllers\Api\V1;

use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\MessageBag;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;

abstract class ApiController
{
    /**
     * Date-range filters aliasing a timestamp column.
     *
     * start_at -> column >= value (start of day for date-only input)
     * end_at   -> column <= value (end of day for date-only input)
     *
     * @return array<int, AllowedFilter>
     */
    protected function dateRangeFilters(string $column = 'created_at'): array
    {
        return [
            AllowedFilter::operator(
                name: 'start_at',
                filterOperator: FilterOperator::GREATER_THAN_OR_EQUAL,
                internalName: $column,
            ),
            AllowedFilter::callback('end_at', function (Builder $query, $value) use ($column) {
                $date = Carbon::parse($value);

                // Date-only input (no time component) should include the whole day.
                if (is_string($value) && ! str_contains($value, ':')) {
                    $date->endOfDay();
                }

                $query->where($query->qualifyColumn($column), '<=', $date);
            }),
        ];
    }

    /**
     * Send a response. The data key is only omitted when the data is null, so empty
     * values such as an empty list or 0 are still returned.
     */
    public static function sendResponse(mixed $data, string $message = 'ok', int $code = Response::HTTP_OK): JsonResponse
    {
        $response = [
            'data' => $data,
            'message' => $message,
        ];

        if ($data === null) {
            unset($response['data']);
        }

        return response()->json(
            data: $response,
            status: $code,
        );
    }

    /**
     * Send a validation error response using Laravel's standard {message, errors} shape.
     */
    public static function sendValidationError(MessageBag $errors): JsonResponse
    {
        return response()->json(
            data: [
                'message' => 'Validation failed.',
                'errors' => $errors,
            ],
            status: Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    /**
     * Throw an exception.
     *
     * @param  Exception  $e
     * @param  int  $code
     *
     * @throws HttpResponseException
     */
    public static function throw($e, $code = 500)
    {
        Log::info($e);

        $response = [
            'message' => $e->getMessage(),
        ];

        throw new HttpResponseException(
            response: response()->json(
                data: $response,
                status: $code,
            ),
        );
    }
}
