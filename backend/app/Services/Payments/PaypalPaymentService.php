<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaypalPaymentService
{
    public function createPayment(Order $order, PaymentTransaction $tx): array
    {
        $cfg = config('services.paypal');
        $clientId = (string) ($cfg['client_id'] ?? '');
        $clientSecret = (string) ($cfg['client_secret'] ?? '');
        $vndRate = max(1, (int) ($cfg['vnd_rate'] ?? 25000));
        $amountUsd = number_format(max(0.01, $order->total / $vndRate), 2, '.', '');

        $returnUrl = (string) ($cfg['return_url'] ?? url('/api/payments/paypal/return'));
        $cancelUrl = (string) ($cfg['cancel_url'] ?? url('/api/payments/paypal/cancel'));

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $tx->transaction_code,
                    'custom_id' => $order->order_code,
                    'description' => "Order {$order->order_code}",
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => $amountUsd,
                    ],
                ],
            ],
            'application_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'user_action' => 'PAY_NOW',
            ],
        ];

        $isMock = (bool) ($cfg['sandbox_mock'] ?? true) || $clientId === '' || $clientSecret === '';

        if ($isMock) {
            $paypalOrderId = 'PAYPAL-MOCK-' . $order->order_code;
            $approveUrl = url("/api/payments/paypal/return?token={$paypalOrderId}&order_code={$order->order_code}");
            $qrUrl = url('/images/qr-thanh-toan.jpg');

            return [
                'mock' => true,
                'gateway_transaction_id' => $paypalOrderId,
                'payment_url' => $approveUrl,
                'qr_url' => $qrUrl,
                'raw_request' => $payload,
                'raw_response' => [
                    'id' => $paypalOrderId,
                    'status' => 'CREATED',
                    'amount_usd' => $amountUsd,
                    'approve_url' => $approveUrl,
                    'qr_url' => $qrUrl,
                ],
                'extra' => [
                    'paypal_order_id' => $paypalOrderId,
                    'amount_usd' => $amountUsd,
                    'vnd_rate' => $vndRate,
                ],
            ];
        }

        $baseUrl = $this->baseUrl((string) ($cfg['mode'] ?? 'sandbox'));
        $accessToken = $this->getAccessToken($baseUrl, $clientId, $clientSecret);

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->post("{$baseUrl}/v2/checkout/orders", $payload);

        $data = $response->json() ?? [];
        if (! $response->successful() || empty($data['id'])) {
            throw new RuntimeException($data['message'] ?? 'Không thể khởi tạo thanh toán PayPal');
        }

        $approveUrl = collect($data['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;
        $qrUrl = $approveUrl
            ? 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . urlencode($approveUrl)
            : null;

        return [
            'mock' => false,
            'gateway_transaction_id' => (string) $data['id'],
            'payment_url' => $approveUrl,
            'qr_url' => $qrUrl,
            'raw_request' => $payload,
            'raw_response' => $data,
            'extra' => [
                'paypal_order_id' => (string) $data['id'],
                'amount_usd' => $amountUsd,
                'vnd_rate' => $vndRate,
            ],
        ];
    }

    public function captureOrder(string $paypalOrderId): array
    {
        $cfg = config('services.paypal');
        $clientId = (string) ($cfg['client_id'] ?? '');
        $clientSecret = (string) ($cfg['client_secret'] ?? '');
        $isMock = (bool) ($cfg['sandbox_mock'] ?? true) || $clientId === '' || $clientSecret === '';

        if ($isMock) {
            return [
                'paid' => true,
                'capture_id' => 'CAP-MOCK-' . $paypalOrderId,
                'status' => 'COMPLETED',
                'raw' => [
                    'id' => $paypalOrderId,
                    'status' => 'COMPLETED',
                    'mock' => true,
                ],
            ];
        }

        $baseUrl = $this->baseUrl((string) ($cfg['mode'] ?? 'sandbox'));
        $accessToken = $this->getAccessToken($baseUrl, $clientId, $clientSecret);

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->withBody('{}', 'application/json')
            ->post("{$baseUrl}/v2/checkout/orders/{$paypalOrderId}/capture");

        $data = $response->json() ?? [];
        $status = (string) ($data['status'] ?? '');
        $captureId = $data['purchase_units'][0]['payments']['captures'][0]['id'] ?? $paypalOrderId;

        return [
            'paid' => $response->successful() && $status === 'COMPLETED',
            'capture_id' => (string) $captureId,
            'status' => $status,
            'raw' => $data,
        ];
    }

    private function getAccessToken(string $baseUrl, string $clientId, string $clientSecret): string
    {
        $response = Http::withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->timeout(15)
            ->post("{$baseUrl}/v1/oauth2/token", [
                'grant_type' => 'client_credentials',
            ]);

        $data = $response->json() ?? [];
        if (! $response->successful() || empty($data['access_token'])) {
            throw new RuntimeException('Không thể xác thực PayPal API');
        }

        return (string) $data['access_token'];
    }

    private function baseUrl(string $mode): string
    {
        return $mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
}
