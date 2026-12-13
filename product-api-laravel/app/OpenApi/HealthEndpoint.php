<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Get(
    path: '/health',
    operationId: 'health',
    description: 'Public, sans cle API',
    summary: "Etat de l'API",
    security: [],
    tags: ['Health'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'API disponible',
            content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'string', example: 'UP')])
        ),
    ]
)]
class HealthEndpoint
{
}
