<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OcbPaymentService
{
    public function createPayment(Order $order, PaymentTransaction $tx): array
    {
        $cfg = config('services.ocb');
        $bankBin = (string) ($cfg['bank_bin'] ?? '970448');
        $accountNumber = (string) ($cfg['account_number'] ?? '0123456789');
        $accountName = (string) ($cfg['account_name'] ?? 'SHOP QUAN AO');
        $amount = (int) $order->total;
        $transferContent = $order->order_code;

        $qrUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            urlencode($bankBin),
            urlencode($accountNumber),
            $amount,
            urlencode($transferContent),
            urlencode($accountName)
        );

        $payload = [
            'merchant_id' => (string) ($cfg['merchant_id'] ?? ''),
            'order_code' => $order->order_code,
            'transaction_code' => $tx->transaction_code,
            'amount' => $amount,
            'currency' => 'VND',
            'description' => "Thanh toan don hang {$order->order_code}",
            'return_url' => (string) ($cfg['return_url'] ?? ''),
            'callback_url' => (string) ($cfg['callback_url'] ?? ''),
        ];

        $endpoint = (string) ($cfg['endpoint'] ?? '');
        $isMock = (bool) ($cfg['sandbox_mock'] ?? true) || $endpoint === '';

        $bankInfo = [
            'bank_code' => 'OCB',
            'bank_name' => 'Ngân hàng TMCP Phương Đông (OCB)',
            'bank_bin' => $bankBin,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'amount' => $amount,
            'transfer_content' => $transferContent,
            'qr_url' => $qrUrl,
        ];

        if ($isMock) {
            $userQrUrl = url('/images/qr-thanh-toan.jpg');

            return [
                'mock' => true,
                'gateway_transaction_id' => 'OCB-MOCK-' . $order->order_code,
                'payment_url' => $userQrUrl,
                'qr_url' => $userQrUrl,
                'raw_request' => $payload,
                'raw_response' => [
                    'status' => 'pending',
                    'message' => 'Khởi tạo thanh toán OCB (VietQR / Sandbox) thành công',
                    'bank_info' => array_merge($bankInfo, ['qr_url' => $userQrUrl]),
                ],
                'extra' => [
                    'bank_info' => array_merge($bankInfo, ['qr_url' => $userQrUrl]),
                ],
            ];
        }

        $signature = hash_hmac(
            'sha256',
            "{$order->order_code}|{$amount}|{$tx->transaction_code}",
            (string) ($cfg['secret_key'] ?? '')
        );

        $response = Http::timeout(15)->post($endpoint, array_merge($payload, [
            'signature' => $signature,
        ]));
        $data = $response->json() ?? [];

        if (! $response->successful()) {
            throw new RuntimeException($data['message'] ?? 'Không thể khởi tạo thanh toán OCB');
        }

        return [
            'mock' => false,
            'gateway_transaction_id' => $data['transaction_id'] ?? null,
            'payment_url' => $data['payment_url'] ?? $qrUrl,
            'qr_url' => $data['qr_url'] ?? $qrUrl,
            'raw_request' => $payload,
            'raw_response' => $data,
            'extra' => [
                'bank_info' => $bankInfo,
            ],
        ];
    }

    public function verifySignature(array $data): bool
    {
        $cfg = config('services.ocb');
        $secretKey = (string) ($cfg['secret_key'] ?? '');
        $isMock = (bool) ($cfg['sandbox_mock'] ?? true);

        if ($isMock && empty($data['signature'])) {
            return true;
        }

        $raw = ($data['order_code'] ?? '')
            . '|' . ($data['amount'] ?? '')
            . '|' . ($data['status'] ?? '')
            . '|' . ($data['transaction_code'] ?? '');

        $expected = hash_hmac('sha256', $raw, $secretKey);

        return hash_equals($expected, (string) ($data['signature'] ?? ''));
    }
}
