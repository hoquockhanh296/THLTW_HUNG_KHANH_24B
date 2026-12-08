<?php

use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| API Routes (tự động có tiền tố /api)
|--------------------------------------------------------------------------
| Mỗi nhóm tài nguyên hỗ trợ:
|   GET    /{tên}             danh sách đang hoạt động (có phân trang)
|   GET    /{tên}/trash       danh sách trong thùng rác (đã xóa mềm)
|   GET    /{tên}/slug/{slug} lấy 1 bản ghi theo slug
|   GET    /{tên}/{id}        lấy 1 bản ghi theo id
|   POST   /{tên}             thêm mới
|   PUT    /{tên}/{id}        cập nhật (PUT / PATCH)
|   DELETE /{tên}/{id}        xóa mềm (chuyển vào thùng rác)
|   DELETE /{tên}/{id}/force  xóa vĩnh viễn khỏi cơ sở dữ liệu
*/

$registerResourceRoutes = function (string $prefix, string $controller): void {
    Route::prefix($prefix)->controller($controller)->group(function () {
        Route::get('/', 'index');
        Route::get('/trash', 'trash');
        Route::get('/slug/{slug}', 'showBySlug');
        Route::get('/{id}', 'showById')->whereNumber('id');
        Route::post('/', 'store');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id');
        Route::delete('/{id}/force', 'forceDelete')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->whereNumber('id');
    });
};

// ===== Danh mục =====
$registerResourceRoutes('categories', CategoryController::class);

// ===== Thương hiệu =====
$registerResourceRoutes('brands', BrandController::class);

// ===== Sản phẩm =====
$registerResourceRoutes('products', ProductController::class);
