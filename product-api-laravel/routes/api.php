<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// toutes les routes /api/** demandent la cle API
Route::middleware('api.key')->group(function () {
    // exercice 1
    Route::patch('products/{product}/price', [ProductController::class, 'updatePrice']);
    Route::apiResource('products', ProductController::class);
});
