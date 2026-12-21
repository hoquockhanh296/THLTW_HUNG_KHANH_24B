<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gateway' => $this->gateway,
            'transaction_code' => $this->transaction_code,
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'payment_url' => $this->payment_url,
            'qr_url' => $this->qr_url,
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
        ];
    }
}
