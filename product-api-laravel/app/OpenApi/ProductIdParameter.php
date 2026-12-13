<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Parameter(
    parameter: 'ProductId',
    name: 'id',
    description: 'Id du produit',
    in: 'path',
    required: true,
    schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
)]
class ProductIdParameter
{
}
