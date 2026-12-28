<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    description: 'The request failed validation',
    properties: [
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'Validation failed.',
        ),
        new OA\Property(
            property: 'errors',
            type: 'object',
            description: 'Validation error messages keyed by field name',
            additionalProperties: new OA\AdditionalProperties(
                type: 'array',
                items: new OA\Items(type: 'string'),
            ),
            example: ['filter.start_at' => ['The filter.start at field must be a valid date.']],
        ),
    ]
)]

class ValidationErrorSchema {}
