<?php

use App\Http\Middleware\ApiKeyMiddleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // /health public, hors groupe web (pas de session) et hors cle API
            Route::get('/health', fn () => response()->json(['status' => 'UP']))->name('health');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['api.key' => ApiKeyMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // toujours du JSON sur api/*, meme sans en-tete Accept
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // validation : 400 (et pas 422) pour respecter le contrat commun
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $errors = collect($e->errors())->map(fn ($messages) => $messages[0]);

            return response()->json([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 400);
        });

        // id inconnu : 404 JSON
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $previous = $e->getPrevious();
            $message = $previous instanceof ModelNotFoundException
                ? 'Product '.implode(',', $previous->getIds()).' not found'
                : 'Not found';

            return response()->json(['status' => 404, 'message' => $message], 404);
        });

        // autres erreurs HTTP sur api/* (405...) au meme format
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'status' => $e->getStatusCode(),
                'message' => $e->getMessage() ?: 'HTTP error',
            ], $e->getStatusCode());
        });
    })->create();
