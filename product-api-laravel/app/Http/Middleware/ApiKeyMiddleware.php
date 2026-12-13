<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Exercice 2 : Authorization: Bearer <API_KEY> sur toutes les routes /api
class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.api_key', '');
        $provided = (string) $request->bearerToken();

        // hash_equals compare en temps constant ; refus si aucune cle configuree
        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['status' => 401, 'message' => 'Missing or invalid API key'], 401);
        }

        return $next($request);
    }
}
