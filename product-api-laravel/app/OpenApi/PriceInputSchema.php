<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Schema(
    schema: 'PriceInput',
    required: ['price'],
    properties: [
        new OA\Property(property: 'price', type: 'number', format: 'double', minimum: 0, example: 69.9),
    ]
)]
class PriceInputSchema
{
}
