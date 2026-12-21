<?php

use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('payments')
    ->controller(PaymentController::class)
    ->group(function () {
        // Endpoint cần đăng nhập
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/{orderId}/status', 'status')->whereNumber('orderId');
            Route::post('/{orderId}/retry', 'retry')->whereNumber('orderId');
            Route::post('/ocb/confirm', 'ocbConfirm');
        });

        // Trang hiển thị mã QR thanh toán
        Route::get('/qr/{transactionCode}', 'qrPage');

        // MoMo IPN & Return
        Route::post('/momo/ipn', 'momoIpn');
        Route::get('/momo/return', 'momoReturn');

        // OCB Callback & Return
        Route::post('/ocb/callback', 'ocbCallback');
        Route::get('/ocb/return', 'ocbReturn');

        // PayPal Capture, Return, Cancel & Webhook
        Route::post('/paypal/capture', 'paypalCapture');
        Route::get('/paypal/return', 'paypalReturn');
        Route::get('/paypal/cancel', 'paypalCancel');
        Route::post('/paypal/webhook', 'paypalWebhook');
    });
