<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MomoPaymentService
{
    public function createPayment(Order $order, PaymentTransaction $tx): array
    {
        $cfg = config('services.momo');
        $partnerCode = (string) ($cfg['partner_code'] ?? '');
        $accessKey = (string) ($cfg['access_key'] ?? '');
        $secretKey = (string) ($cfg['secret_key'] ?? '');
        $redirectUrl = (string) ($cfg['redirect_url'] ?? '');
        $ipnUrl = (string) ($cfg['ipn_url'] ?? '');
        $requestType = 'captureWallet';
        $extraData = base64_encode(json_encode([
            'order_code' => $order->order_code,
            'transaction_code' => $tx->transaction_code,
        ], JSON_UNESCAPED_UNICODE));

        $orderInfo = "Thanh toan don hang {$order->order_code}";
        $amount = (string) $order->total;
        $requestId = $tx->transaction_code;
        $momoOrderId = $tx->transaction_code;

        $rawHash = "accessKey={$accessKey}&amount={$amount}&extraData={$extraData}"
            . "&ipnUrl={$ipnUrl}&orderId={$momoOrderId}&orderInfo={$orderInfo}"
            . "&partnerCode={$partnerCode}&redirectUrl={$redirectUrl}"
            . "&requestId={$requestId}&requestType={$requestType}";

        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        $payload = [
            'partnerCode' => $partnerCode,
            'accessKey' => $accessKey,
            'requestId' => $requestId,
            'amount' => $amount,
            'orderId' => $momoOrderId,
            'orderInfo' => $orderInfo,
            'redirectUrl' => $redirectUrl,
            'ipnUrl' => $ipnUrl,
            'extraData' => $extraData,
            'requestType' => $requestType,
            'signature' => $signature,
            'lang' => 'vi',
        ];

        $isMock = (bool) ($cfg['sandbox_mock'] ?? true) || $partnerCode === '' || $accessKey === '' || $secretKey === '';

        if ($isMock) {
            $mockUrl = url("/api/payments/momo/return?orderId={$momoOrderId}&requestId={$requestId}&resultCode=0&amount={$amount}");
            $qrUrl = url('/images/qr-thanh-toan.jpg');

            return [
                'mock' => true,
                'gateway_transaction_id' => 'MOMO-MOCK-' . $order->order_code,
                'payment_url' => $mockUrl,
                'qr_url' => $qrUrl,
                'raw_request' => $payload,
                'raw_response' => [
                    'resultCode' => 0,
                    'message' => 'Sandbox mock MoMo payment created',
                    'payUrl' => $mockUrl,
                    'qrCodeUrl' => $qrUrl,
                ],
                'extra' => [
                    'deeplink' => "momo://app?action=payWithApp&orderId={$momoOrderId}",
                ],
            ];
        }

        $response = Http::timeout(15)->post((string) $cfg['endpoint'], $payload);
        $data = $response->json() ?? [];

        if (! $response->successful() || (int) ($data['resultCode'] ?? -1) !== 0) {
            throw new RuntimeException($data['message'] ?? 'Không thể khởi tạo thanh toán MoMo');
        }

        return [
            'mock' => false,
            'gateway_transaction_id' => isset($data['transId']) ? (string) $data['transId'] : null,
            'payment_url' => $data['payUrl'] ?? null,
            'qr_url' => $data['qrCodeUrl'] ?? null,
            'raw_request' => $payload,
            'raw_response' => $data,
            'extra' => [
                'deeplink' => $data['deeplink'] ?? null,
            ],
        ];
    }

    public function verifySignature(array $data): bool
    {
        $cfg = config('services.momo');
        $secretKey = (string) ($cfg['secret_key'] ?? '');
        $accessKey = (string) ($cfg['access_key'] ?? '');
        $isMock = (bool) ($cfg['sandbox_mock'] ?? true) || $secretKey === '';

        if ($isMock && empty($data['signature'])) {
            return true;
        }

        $rawHash = 'accessKey=' . $accessKey
            . '&amount=' . ($data['amount'] ?? '')
            . '&extraData=' . ($data['extraData'] ?? '')
            . '&message=' . ($data['message'] ?? '')
            . '&orderId=' . ($data['orderId'] ?? '')
            . '&orderInfo=' . ($data['orderInfo'] ?? '')
            . '&orderType=' . ($data['orderType'] ?? '')
            . '&partnerCode=' . ($data['partnerCode'] ?? '')
            . '&payType=' . ($data['payType'] ?? '')
            . '&requestId=' . ($data['requestId'] ?? '')
            . '&responseTime=' . ($data['responseTime'] ?? '')
            . '&resultCode=' . ($data['resultCode'] ?? '')
            . '&transId=' . ($data['transId'] ?? '');

        $expected = hash_hmac('sha256', $rawHash, $secretKey);

        return hash_equals($expected, (string) ($data['signature'] ?? ''));
    }
}
