<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'user_id' => $this->user_id,
            'receiver_name' => $this->receiver_name,
            'receiver_phone' => $this->receiver_phone,
            'shipping_address' => $this->shipping_address,
            'note' => $this->note,
            'coupon_id' => $this->coupon_id,
            'coupon' => $this->whenLoaded('coupon', fn () => [
                'id' => $this->coupon->id,
                'code' => $this->coupon->code,
                'discount_type' => $this->coupon->discount_type,
                'discount_value' => $this->coupon->discount_value,
            ]),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping_fee' => $this->shipping_fee,
            'total' => $this->total,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->payment_status_label,
            'paid_at' => $this->paid_at,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'full_name' => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ]),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'payment_transaction' => new PaymentTransactionResource(
                $this->whenLoaded('latestPaymentTransaction')
            ),
            'created_at' => $this->created_at,
        ];
    }
}
