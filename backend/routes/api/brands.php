<?php

use App\Http\Controllers\Api\BrandController;
use Illuminate\Support\Facades\Route;

Route::prefix('brands')->controller(BrandController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/slug/{slug}', 'showBySlug');
    Route::get('/{id}', 'showById')->whereNumber('id');
    Route::post('/', 'store');
    Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id');
    Route::delete('/{id}', 'destroy')->whereNumber('id');
});
