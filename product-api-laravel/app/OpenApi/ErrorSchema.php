<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Schema(
    schema: 'Error',
    required: ['status', 'message'],
    properties: [
        new OA\Property(property: 'status', type: 'integer', example: 400),
        new OA\Property(property: 'message', type: 'string', example: 'Validation failed'),
        new OA\Property(
            property: 'errors',
            description: 'Erreurs par champ (uniquement pour la validation)',
            type: 'object',
            example: ['name' => 'The name field is required.'],
            additionalProperties: new OA\AdditionalProperties(type: 'string')
        ),
    ]
)]
class ErrorSchema
{
}
