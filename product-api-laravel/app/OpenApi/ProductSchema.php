<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Schema(
    schema: 'Product',
    required: ['id', 'name', 'price'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Clavier mécanique'),
        new OA\Property(property: 'price', type: 'number', format: 'double', example: 79.99),
    ]
)]
class ProductSchema
{
}
