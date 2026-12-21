<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| API Routes (tự động có tiền tố /api)
|--------------------------------------------------------------------------
| Mỗi tài nguyên (categories, brands, products) có các route:
|   GET    /{tên}                danh sách có phân trang
|   GET    /{tên}/trash          thùng rác (đã xóa mềm)
|   GET    /{tên}/slug/{slug}    lấy 1 bản ghi theo slug
|   GET    /{tên}/{id}           lấy 1 bản ghi theo id
|   POST   /{tên}                thêm mới
|   PUT    /{tên}/{id}           cập nhật
|   DELETE /{tên}/{id}           xóa mềm
|   POST   /{tên}/{id}/restore   khôi phục
|   DELETE /{tên}/{id}/force     xóa vĩnh viễn
*/

require __DIR__ . '/api/auth.php';
require __DIR__ . '/api/categories.php';
require __DIR__ . '/api/brands.php';
require __DIR__ . '/api/products.php';
require __DIR__ . '/api/users.php';
require __DIR__ . '/api/cart.php';
require __DIR__ . '/api/orders.php';
require __DIR__ . '/api/payments.php';
