<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentTransactionResource;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\Payments\MomoPaymentService;
use App\Services\Payments\OcbPaymentService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\PaypalPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly MomoPaymentService $momo,
        private readonly OcbPaymentService $ocb,
        private readonly PaypalPaymentService $paypal,
    ) {
    }

    /** GET /api/payments/qr/{transactionCode} — Trang hiển thị mã QR thanh toán (MoMo / OCB / PayPal) */
    public function qrPage(string $transactionCode): Response|JsonResponse
    {
        $tx = PaymentTransaction::with('order')
            ->where('transaction_code', $transactionCode)
            ->first();

        if (! $tx || ! $tx->order) {
            return $this->notFound('Không tìm thấy giao dịch thanh toán');
        }

        $gatewayNames = [
            Order::PAYMENT_MOMO => 'MoMo · VietQR',
            Order::PAYMENT_OCB => 'OCB · VietQR · Napas 247',
            Order::PAYMENT_PAYPAL => 'PayPal QR Checkout',
        ];

        $title = e($gatewayNames[$tx->gateway] ?? strtoupper($tx->gateway));
        $qrUrl = e($tx->qr_url ?: url('/images/qr-thanh-toan.jpg'));
        $orderCode = e($tx->order->order_code);
        $amount = number_format((int) $tx->amount, 0, ',', '.') . ' đ';
        $isPaid = $tx->status === PaymentTransaction::STATUS_PAID;
        $statusText = $isPaid ? 'Đã thanh toán thành công' : 'Quét mã QR để thanh toán';
        $confirmUrl = match ($tx->gateway) {
            Order::PAYMENT_MOMO => e(url("/api/payments/momo/return?orderId={$tx->transaction_code}&requestId={$tx->transaction_code}&resultCode=0")),
            Order::PAYMENT_OCB => e(url("/api/payments/ocb/return?order_code={$tx->order->order_code}&transaction_code={$tx->transaction_code}&status=paid")),
            Order::PAYMENT_PAYPAL => e(url("/api/payments/paypal/return?token={$tx->gateway_transaction_id}&order_code={$tx->order->order_code}")),
            default => '',
        };
        $confirmButton = (! $isPaid && $confirmUrl !== '')
            ? "<a class=\"btn\" href=\"{$confirmUrl}\">Xác nhận đã chuyển khoản</a>"
            : '';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thanh toán {$title}</title>
  <style>
    body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #fdf2f8; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
    .card { background: #fff; border-radius: 20px; padding: 28px 32px; box-shadow: 0 12px 32px rgba(0,0,0,0.08); text-align: center; max-width: 360px; width: 90%; }
    .brand { font-weight: 700; font-size: 18px; color: #ae2070; margin-bottom: 16px; }
    .qr { width: 260px; height: 260px; border-radius: 12px; border: 1px solid #f1f5f9; object-fit: contain; }
    .amount { font-size: 24px; font-weight: 700; color: #0f172a; margin: 16px 0 6px; }
    .meta { font-size: 14px; color: #475569; margin: 4px 0; }
    .status { display: inline-block; margin-top: 12px; padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; background: #fce7f3; color: #9d174d; }
    .btn { display: block; margin-top: 14px; padding: 10px 16px; border-radius: 10px; background: #ae2070; color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; }
  </style>
</head>
<body>
  <div class="card">
    <div class="brand">{$title}</div>
    <img class="qr" src="{$qrUrl}" alt="QR Code Thanh Toán">
    <div class="amount">{$amount}</div>
    <div class="meta">Mã đơn hàng: <strong>{$orderCode}</strong></div>
    <div class="meta">Mã giao dịch: {$transactionCode}</div>
    <div class="status">{$statusText}</div>
    {$confirmButton}
  </div>
</body>
</html>
HTML;

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /** GET /api/payments/{orderId}/status — Kiểm tra trạng thái thanh toán của đơn hàng */
    public function status(Request $request, int $orderId): JsonResponse
    {
        $order = $this->findAccessibleOrder($request, $orderId);
        if (! $order) {
            return $this->notFound('Không tìm thấy đơn hàng');
        }

        $order->load('latestPaymentTransaction');

        return $this->success([
            'order_id' => $order->id,
            'order_code' => $order->order_code,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'status' => $order->status,
            'paid_at' => $order->paid_at,
            'transaction' => $order->latestPaymentTransaction
                ? new PaymentTransactionResource($order->latestPaymentTransaction)
                : null,
        ], 'Lấy trạng thái thanh toán thành công');
    }

    /** POST /api/payments/{orderId}/retry — Tạo lại giao dịch thanh toán online */
    public function retry(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => [
                'sometimes',
                'string',
                Rule::in([
                    Order::PAYMENT_COD,
                    Order::PAYMENT_MOMO,
                    Order::PAYMENT_OCB,
                    Order::PAYMENT_PAYPAL,
                ]),
            ],
        ]);

        $order = $this->findAccessibleOrder($request, $orderId);
        if (! $order) {
            return $this->notFound('Không tìm thấy đơn hàng');
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return $this->error('Đơn hàng đã bị hủy, không thể thanh toán', 422);
        }

        if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
            return $this->error('Đơn hàng này đã được thanh toán', 422);
        }

        $method = $validated['payment_method'] ?? $order->payment_method;
        if ($method !== $order->payment_method) {
            $order->update([
                'payment_method' => $method,
                'payment_status' => $method === Order::PAYMENT_COD
                    ? Order::PAYMENT_STATUS_UNPAID
                    : Order::PAYMENT_STATUS_PENDING,
            ]);
        }

        $payment = $this->paymentService->initiatePayment($order->fresh());
        $order->load(['items', 'coupon', 'latestPaymentTransaction']);

        return $this->success([
            'order' => new OrderResource($order),
            'payment' => $payment,
        ], 'Khởi tạo lại thanh toán thành công');
    }

    /** POST /api/payments/momo/ipn — Webhook IPN từ MoMo */
    public function momoIpn(Request $request): JsonResponse
    {
        $data = $request->all();

        if (! $this->momo->verifySignature($data)) {
            return $this->error('Chữ ký MoMo không hợp lệ', 400);
        }

        $txCode = (string) ($data['orderId'] ?? '');
        $tx = PaymentTransaction::where('transaction_code', $txCode)
            ->where('gateway', Order::PAYMENT_MOMO)
            ->first();

        if (! $tx) {
            return $this->notFound('Không tìm thấy giao dịch MoMo');
        }

        $resultCode = (int) ($data['resultCode'] ?? -1);
        if ($resultCode === 0) {
            $order = $this->paymentService->markTransactionPaid(
                $tx,
                isset($data['transId']) ? (string) $data['transId'] : null,
                $data
            );

            return $this->success(new OrderResource($order), 'Thanh toán MoMo thành công');
        }

        $order = $this->paymentService->markTransactionFailed($tx, $data);

        return $this->json([
            'success' => false,
            'message' => $data['message'] ?? 'Thanh toán MoMo thất bại',
            'data' => new OrderResource($order),
        ], 400);
    }

    /** GET /api/payments/momo/return — Return URL sau khi thanh toán MoMo */
    public function momoReturn(Request $request): JsonResponse
    {
        return $this->momoIpn($request);
    }

    /** POST /api/payments/ocb/callback — Webhook / Callback từ OCB */
    public function ocbCallback(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_code' => ['required_without:transaction_code', 'string'],
            'transaction_code' => ['required_without:order_code', 'string'],
            'amount' => ['sometimes', 'numeric'],
            'status' => ['required', 'string', Rule::in(['paid', 'success', 'completed', 'failed', 'cancelled'])],
            'gateway_transaction_id' => ['nullable', 'string', 'max:120'],
            'signature' => ['nullable', 'string'],
        ]);

        if (! $this->ocb->verifySignature($request->all())) {
            return $this->error('Chữ ký OCB không hợp lệ', 400);
        }

        $tx = $this->findTransactionByCodeOrOrder(
            Order::PAYMENT_OCB,
            $validated['transaction_code'] ?? null,
            $validated['order_code'] ?? null
        );

        if (! $tx) {
            return $this->notFound('Không tìm thấy giao dịch OCB');
        }

        if (in_array($validated['status'], ['paid', 'success', 'completed'], true)) {
            $order = $this->paymentService->markTransactionPaid(
                $tx,
                $validated['gateway_transaction_id'] ?? ('OCB-' . $tx->order->order_code),
                $request->all()
            );

            return $this->success(new OrderResource($order), 'Thanh toán OCB thành công');
        }

        $txStatus = $validated['status'] === 'cancelled'
            ? PaymentTransaction::STATUS_CANCELLED
            : PaymentTransaction::STATUS_FAILED;

        $order = $this->paymentService->markTransactionFailed($tx, $request->all(), $txStatus);

        return $this->json([
            'success' => false,
            'message' => 'Thanh toán OCB chưa hoàn tất hoặc bị hủy',
            'data' => new OrderResource($order),
        ], 400);
    }

    /** GET /api/payments/ocb/return — Return URL từ OCB */
    public function ocbReturn(Request $request): JsonResponse
    {
        return $this->ocbCallback($request);
    }

    /** POST /api/payments/ocb/confirm — Xác nhận thanh toán OCB (sandbox hoặc admin xác nhận chuyển khoản) */
    public function ocbConfirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required_without:order_code', 'integer'],
            'order_code' => ['required_without:order_id', 'string'],
            'gateway_transaction_id' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $isSandbox = (bool) config('services.ocb.sandbox_mock', true);

        if ($user->role !== 'admin' && ! $isSandbox) {
            return $this->error('Chỉ quản trị viên mới có thể xác nhận chuyển khoản OCB', 403);
        }

        $orderQuery = Order::query();
        if ($user->role !== 'admin') {
            $orderQuery->where('user_id', $user->id);
        }

        if (! empty($validated['order_id'])) {
            $orderQuery->where('id', $validated['order_id']);
        } else {
            $orderQuery->where('order_code', $validated['order_code']);
        }

        $order = $orderQuery->first();
        if (! $order) {
            return $this->notFound('Không tìm thấy đơn hàng');
        }

        if ($order->payment_method !== Order::PAYMENT_OCB) {
            return $this->error('Đơn hàng không sử dụng phương thức thanh toán OCB', 422);
        }

        $tx = $order->paymentTransactions()
            ->where('gateway', Order::PAYMENT_OCB)
            ->latest('id')
            ->first();

        if (! $tx) {
            return $this->notFound('Không tìm thấy giao dịch OCB cho đơn hàng này');
        }

        $updatedOrder = $this->paymentService->markTransactionPaid(
            $tx,
            $validated['gateway_transaction_id'] ?? ('OCB-CONFIRMED-' . $order->order_code),
            ['confirmed_by' => $user->id, 'sandbox' => $isSandbox]
        );

        return $this->success(new OrderResource($updatedOrder), 'Xác nhận thanh toán OCB thành công');
    }

    /** POST /api/payments/paypal/capture — Capture giao dịch PayPal sau khi khách approve */
    public function paypalCapture(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'paypal_order_id' => ['required_without:order_code', 'string', 'max:120'],
            'order_code' => ['required_without:paypal_order_id', 'string', 'max:30'],
        ]);

        $txQuery = PaymentTransaction::where('gateway', Order::PAYMENT_PAYPAL);
        if (! empty($validated['paypal_order_id'])) {
            $txQuery->where('gateway_transaction_id', $validated['paypal_order_id']);
        } else {
            $txQuery->whereHas('order', fn ($q) => $q->where('order_code', $validated['order_code']));
        }

        $tx = $txQuery->latest('id')->first();
        if (! $tx) {
            return $this->notFound('Không tìm thấy giao dịch PayPal');
        }

        $paypalOrderId = (string) ($validated['paypal_order_id'] ?? $tx->gateway_transaction_id);
        $captureResult = $this->paypal->captureOrder($paypalOrderId);

        if ($captureResult['paid']) {
            $order = $this->paymentService->markTransactionPaid(
                $tx,
                $captureResult['capture_id'] ?: $paypalOrderId,
                $captureResult['raw']
            );

            return $this->success(new OrderResource($order), 'Thanh toán PayPal thành công');
        }

        $order = $this->paymentService->markTransactionFailed($tx, $captureResult['raw']);

        return $this->json([
            'success' => false,
            'message' => 'Capture thanh toán PayPal thất bại',
            'data' => new OrderResource($order),
        ], 400);
    }

    /** GET /api/payments/paypal/return — Return URL từ PayPal (tự động capture bằng ?token=...) */
    public function paypalReturn(Request $request): JsonResponse
    {
        $token = $request->query('token');
        $orderCode = $request->query('order_code');

        if (! $token && ! $orderCode) {
            return $this->error('Thiếu mã token hoặc order_code từ PayPal', 400);
        }

        $request->merge([
            'paypal_order_id' => $token,
            'order_code' => $orderCode,
        ]);

        return $this->paypalCapture($request);
    }

    /** GET /api/payments/paypal/cancel — Khách hủy thanh toán trên PayPal */
    public function paypalCancel(Request $request): JsonResponse
    {
        $token = $request->query('token');
        if ($token) {
            $tx = PaymentTransaction::where('gateway', Order::PAYMENT_PAYPAL)
                ->where('gateway_transaction_id', $token)
                ->latest('id')
                ->first();

            if ($tx) {
                $this->paymentService->markTransactionFailed(
                    $tx,
                    $request->all(),
                    PaymentTransaction::STATUS_CANCELLED
                );
            }
        }

        return $this->json([
            'success' => false,
            'message' => 'Khách hàng đã hủy thanh toán PayPal',
            'data' => null,
        ], 200);
    }

    /** POST /api/payments/paypal/webhook — Webhook từ PayPal */
    public function paypalWebhook(Request $request): JsonResponse
    {
        $eventType = (string) $request->input('event_type', '');
        $resource = (array) $request->input('resource', []);
        $paypalOrderId = $resource['supplementary_data']['related_ids']['order_id']
            ?? $resource['id']
            ?? null;

        if (! $paypalOrderId) {
            return $this->success(null, 'Webhook PayPal đã nhận (không có order_id)');
        }

        $tx = PaymentTransaction::where('gateway', Order::PAYMENT_PAYPAL)
            ->where('gateway_transaction_id', (string) $paypalOrderId)
            ->latest('id')
            ->first();

        if (! $tx) {
            return $this->notFound('Không tìm thấy giao dịch PayPal');
        }

        if ($eventType === 'PAYMENT.CAPTURE.COMPLETED' || $eventType === 'CHECKOUT.ORDER.APPROVED') {
            $order = $this->paymentService->markTransactionPaid(
                $tx,
                (string) ($resource['id'] ?? $paypalOrderId),
                $request->all()
            );

            return $this->success(new OrderResource($order), 'Cập nhật thanh toán PayPal thành công');
        }

        if (in_array($eventType, ['PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED'], true)) {
            $order = $this->paymentService->markTransactionFailed($tx, $request->all());

            return $this->json([
                'success' => false,
                'message' => 'Thanh toán PayPal bị từ chối',
                'data' => new OrderResource($order),
            ], 400);
        }

        return $this->success(null, 'Webhook PayPal đã được ghi nhận');
    }

    private function findAccessibleOrder(Request $request, int $orderId): ?Order
    {
        $user = $request->user();
        $query = Order::query();
        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return $query->find($orderId);
    }

    private function findTransactionByCodeOrOrder(
        string $gateway,
        ?string $transactionCode,
        ?string $orderCode
    ): ?PaymentTransaction {
        $query = PaymentTransaction::with('order')->where('gateway', $gateway);

        if ($transactionCode) {
            $query->where('transaction_code', $transactionCode);
        } elseif ($orderCode) {
            $query->whereHas('order', fn ($q) => $q->where('order_code', $orderCode));
        } else {
            return null;
        }

        return $query->latest('id')->first();
    }
}
