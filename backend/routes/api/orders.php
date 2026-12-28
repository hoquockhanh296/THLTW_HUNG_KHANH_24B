<?php

use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('orders')
    ->middleware('auth:sanctum')
    ->controller(OrderController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/checkout', 'checkout');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/{id}/cancel', 'cancel')->whereNumber('id');

        Route::middleware('admin')->group(function () {
            Route::match(['put', 'patch'], '/{id}/status', 'updateStatus')->whereNumber('id');
        });
    });

Route::prefix('admin/orders')
    ->middleware(['auth:sanctum', 'admin'])
    ->controller(OrderController::class)
    ->group(function () {
        Route::get('/', 'adminIndex');
        Route::match(['put', 'patch'], '/{id}/status', 'updateStatus')->whereNumber('id');
    });
