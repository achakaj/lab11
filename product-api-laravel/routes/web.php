<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Product API - Laravel',
    'docs' => url('/docs'),
    'health' => url('/health'),
]));
