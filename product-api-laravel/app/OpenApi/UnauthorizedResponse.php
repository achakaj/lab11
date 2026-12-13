<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

// composant OpenAPI commun (une classe par composant pour que swagger-php ne les fusionne pas)
#[OA\Response(response: 'Unauthorized', description: 'Cle API absente ou invalide', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
class UnauthorizedResponse
{
}
