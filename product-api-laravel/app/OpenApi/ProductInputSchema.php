<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Schema(
    schema: 'ProductInput',
    required: ['name', 'price'],
    properties: [
        new OA\Property(property: 'name', type: 'string', minLength: 1, example: 'Clavier mécanique'),
        new OA\Property(property: 'price', type: 'number', format: 'double', minimum: 0, example: 79.99),
    ]
)]
class ProductInputSchema
{
}
