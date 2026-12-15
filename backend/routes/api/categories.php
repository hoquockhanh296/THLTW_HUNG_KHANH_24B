<?php

use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('categories')->controller(CategoryController::class)->group(function () {
    Route::get('/', 'index');                        // danh sách + phân trang
    Route::get('/slug/{slug}', 'showBySlug');        // lấy 1 theo slug
    Route::get('/{id}', 'showById')->whereNumber('id'); // lấy 1 theo id

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::get('/trash', 'trash');                   // danh sách đã xóa mềm
        Route::post('/', 'store');                       // thêm mới
        Route::post('/{id}/restore', 'restore')->whereNumber('id'); // khôi phục
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id'); // cập nhật
        Route::delete('/{id}', 'destroy')->whereNumber('id'); // xóa mềm
        Route::delete('/{id}/force', 'forceDelete')->whereNumber('id'); // xóa vĩnh viễn
    });
});
