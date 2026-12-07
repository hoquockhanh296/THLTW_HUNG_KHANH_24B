<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Tự nạp tất cả file route con trong thư mục routes/api/
// (categories.php, brands.php, products.php, ...)
foreach (glob(__DIR__ . '/api/*.php') as $file) {
    require $file;
}
