<?php

use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
/*
|--------------------------------------------------------------------------
| API Routes (tự động có tiền tố /api)
|--------------------------------------------------------------------------
| Mỗi nhóm có 3 route:
|   GET /{tên}              danh sách có phân trang (page, per_page, ...)
|   GET /{tên}/slug/{slug}  lấy 1 bản ghi theo slug
|   GET /{tên}/{id}         lấy 1 bản ghi theo id
*/

// ===== Danh mục =====
Route::prefix('categories')->controller(CategoryController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/slug/{slug}', 'showBySlug');
    Route::get('/{id}', 'showById')->whereNumber('id');
});

// ===== Thương hiệu =====
Route::prefix('brands')->controller(BrandController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/slug/{slug}', 'showBySlug');
    Route::get('/{id}', 'showById')->whereNumber('id');
});

// ===== Sản phẩm =====
Route::prefix('products')->controller(ProductController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/slug/{slug}', 'showBySlug');
    Route::get('/{id}', 'showById')->whereNumber('id');
});