<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

// Metadonnees OpenAPI (attributs PHP 8 de swagger-php, equivalent des @OA\Info, @OA\Server...)
#[OA\Info(
    version: '1.0',
    title: 'Product API - Laravel',
    description: 'API REST de gestion de produits (CRUD + PATCH du prix). Les routes /api/** demandent une cle API, /health est public.'
)]
#[OA\Server(url: 'http://localhost:8000', description: 'dev')]
#[OA\Server(url: 'http://localhost:8083', description: 'docker')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    description: 'Cle API passee dans Authorization, Bearer suivi de la valeur de API_KEY'
)]
#[OA\Tag(name: 'Products', description: 'Gestion des produits')]
#[OA\Tag(name: 'Health', description: 'Etat du service (public)')]
abstract class Controller
{
    //
}
