<?php

use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->controller(ProductController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/slug/{slug}', 'showBySlug');
    Route::get('/{id}', 'showById')->whereNumber('id');

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::get('/trash', 'trash');
        Route::post('/', 'store');
        Route::post('/{id}/restore', 'restore')->whereNumber('id');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->whereNumber('id');
        Route::delete('/{id}/force', 'forceDelete')->whereNumber('id');
    });
});
