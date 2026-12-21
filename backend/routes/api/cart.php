<?php

use App\Http\Controllers\Api\CartController;
use Illuminate\Support\Facades\Route;

Route::prefix('cart')
    ->middleware('auth:sanctum')
    ->controller(CartController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/sync', 'sync');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->whereNumber('id');
        Route::delete('/', 'clear');
    });
