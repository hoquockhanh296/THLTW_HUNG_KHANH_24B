<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'variant_id' => $this->variant_id,
            'product_name' => $this->product_name,
            'size' => $this->size,
            'color' => $this->color,
            'price' => $this->price,
            'quantity' => $this->quantity,
            'subtotal' => $this->price * $this->quantity,
        ];
    }
}
