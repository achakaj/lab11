<?php

namespace App\Http\Controllers;

use App\Http\Requests\PriceRequest;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

// renvoie directement les modeles : tableau JSON simple, sans enveloppe "data"
class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/products',
        operationId: 'listProducts',
        description: 'Renvoie un tableau JSON simple (pas de pagination)',
        summary: 'Lister les produits',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        responses: [
            new OA\Response(response: 200, description: 'Liste des produits', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/Product'))),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json(Product::query()->orderBy('id')->get());
    }

    #[OA\Post(
        path: '/api/products',
        operationId: 'createProduct',
        summary: 'Creer un produit',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductInput')),
        tags: ['Products'],
        responses: [
            new OA\Response(response: 201, description: 'Produit cree', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(ref: '#/components/responses/BadRequest', response: 400),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
        ]
    )]
    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::create($this->clean($request->validated()));

        return response()->json($product->fresh(), 201);
    }

    #[OA\Get(
        path: '/api/products/{id}',
        operationId: 'getProduct',
        summary: 'Recuperer un produit par son id',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/ProductId')],
        responses: [
            new OA\Response(response: 200, description: 'Produit trouve', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(ref: '#/components/responses/BadRequest', response: 400),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        ]
    )]
    public function show(Product $product): JsonResponse
    {
        return response()->json($product);
    }

    #[OA\Put(
        path: '/api/products/{id}',
        operationId: 'updateProduct',
        summary: 'Modifier un produit',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductInput')),
        tags: ['Products'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/ProductId')],
        responses: [
            new OA\Response(response: 200, description: 'Produit modifie', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(ref: '#/components/responses/BadRequest', response: 400),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        ]
    )]
    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $product->update($this->clean($request->validated()));

        return response()->json($product->fresh());
    }

    #[OA\Patch(
        path: '/api/products/{id}/price',
        operationId: 'updateProductPrice',
        summary: 'Modifier uniquement le prix (exercice 1)',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PriceInput')),
        tags: ['Products'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/ProductId')],
        responses: [
            new OA\Response(response: 200, description: 'Prix modifie', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(ref: '#/components/responses/BadRequest', response: 400),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        ]
    )]
    public function updatePrice(PriceRequest $request, Product $product): JsonResponse
    {
        $product->update(['price' => round((float) $request->validated('price'), 2)]);

        return response()->json($product->fresh());
    }

    #[OA\Delete(
        path: '/api/products/{id}',
        operationId: 'deleteProduct',
        summary: 'Supprimer un produit',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/ProductId')],
        responses: [
            new OA\Response(response: 204, description: 'Produit supprime'),
            new OA\Response(ref: '#/components/responses/BadRequest', response: 400),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        ]
    )]
    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }

    // nom sans espaces autour, prix arrondi a 2 decimales
    private function clean(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'price' => round((float) $data['price'], 2),
        ];
    }
}
