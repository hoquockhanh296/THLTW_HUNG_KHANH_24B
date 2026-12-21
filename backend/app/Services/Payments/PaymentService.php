<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly MomoPaymentService $momo,
        private readonly OcbPaymentService $ocb,
        private readonly PaypalPaymentService $paypal,
    ) {
    }

    public function initiatePayment(Order $order): array
    {
        $txCode = $order->order_code . '-' . now()->format('His') . '-' . Str::upper(Str::random(4));

        $tx = PaymentTransaction::create([
            'order_id' => $order->id,
            'gateway' => $order->payment_method,
            'transaction_code' => $txCode,
            'amount' => $order->total,
            'currency' => 'VND',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        if ($order->payment_method === Order::PAYMENT_COD) {
            $tx->update([
                'raw_response' => ['message' => 'Thanh toán tiền mặt khi nhận hàng (COD)'],
            ]);

            return [
                'gateway' => Order::PAYMENT_COD,
                'transaction_code' => $tx->transaction_code,
                'status' => $tx->status,
                'payment_url' => null,
                'qr_url' => null,
                'message' => 'Đơn hàng COD đã được tạo, thanh toán khi nhận hàng',
            ];
        }

        $result = match ($order->payment_method) {
            Order::PAYMENT_MOMO => $this->momo->createPayment($order, $tx),
            Order::PAYMENT_OCB => $this->ocb->createPayment($order, $tx),
            Order::PAYMENT_PAYPAL => $this->paypal->createPayment($order, $tx),
        };

        $tx->update([
            'gateway_transaction_id' => $result['gateway_transaction_id'] ?? null,
            'payment_url' => $result['payment_url'] ?? null,
            'qr_url' => $result['qr_url'] ?? null,
            'raw_request' => $result['raw_request'] ?? null,
            'raw_response' => $result['raw_response'] ?? null,
        ]);

        return array_merge([
            'gateway' => $order->payment_method,
            'transaction_code' => $tx->transaction_code,
            'gateway_transaction_id' => $tx->gateway_transaction_id,
            'status' => $tx->status,
            'payment_url' => $tx->payment_url,
            'qr_url' => $tx->qr_url,
            'qr_page_url' => url("/api/payments/qr/{$tx->transaction_code}"),
            'mock' => $result['mock'] ?? false,
        ], $result['extra'] ?? []);
    }

    public function markTransactionPaid(
        PaymentTransaction $tx,
        ?string $gatewayTransactionId = null,
        array $rawResponse = []
    ): Order {
        return DB::transaction(function () use ($tx, $gatewayTransactionId, $rawResponse): Order {
            $lockedTx = PaymentTransaction::lockForUpdate()->findOrFail($tx->id);
            $order = Order::lockForUpdate()->findOrFail($lockedTx->order_id);

            if ($lockedTx->status !== PaymentTransaction::STATUS_PAID) {
                $now = now();
                $lockedTx->update([
                    'status' => PaymentTransaction::STATUS_PAID,
                    'gateway_transaction_id' => $gatewayTransactionId ?: $lockedTx->gateway_transaction_id,
                    'raw_response' => $rawResponse ?: $lockedTx->raw_response,
                    'paid_at' => $now,
                ]);

                if ($order->payment_status !== Order::PAYMENT_STATUS_PAID) {
                    $orderUpdates = [
                        'payment_status' => Order::PAYMENT_STATUS_PAID,
                        'paid_at' => $now,
                    ];

                    if ($order->status === Order::STATUS_PENDING) {
                        $orderUpdates['status'] = Order::STATUS_CONFIRMED;
                    }

                    $order->update($orderUpdates);
                }
            }

            return $order->fresh(['items', 'coupon', 'latestPaymentTransaction']);
        });
    }

    public function markTransactionFailed(
        PaymentTransaction $tx,
        array $rawResponse = [],
        string $txStatus = PaymentTransaction::STATUS_FAILED
    ): Order {
        return DB::transaction(function () use ($tx, $rawResponse, $txStatus): Order {
            $lockedTx = PaymentTransaction::lockForUpdate()->findOrFail($tx->id);
            $order = Order::lockForUpdate()->findOrFail($lockedTx->order_id);

            if ($lockedTx->status !== PaymentTransaction::STATUS_PAID) {
                $lockedTx->update([
                    'status' => $txStatus,
                    'raw_response' => $rawResponse ?: $lockedTx->raw_response,
                ]);

                if ($order->payment_status !== Order::PAYMENT_STATUS_PAID) {
                    $order->update([
                        'payment_status' => Order::PAYMENT_STATUS_FAILED,
                    ]);
                }
            }

            return $order->fresh(['items', 'coupon', 'latestPaymentTransaction']);
        });
    }
}
