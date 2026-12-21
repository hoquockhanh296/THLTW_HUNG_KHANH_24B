<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receiver_name' => ['required', 'string', 'max:100'],
            'receiver_phone' => ['required', 'string', 'max:20'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'payment_method' => [
                'required',
                'string',
                Rule::in([
                    Order::PAYMENT_COD,
                    Order::PAYMENT_MOMO,
                    Order::PAYMENT_OCB,
                    Order::PAYMENT_PAYPAL,
                ]),
            ],
            'coupon_code' => ['nullable', 'string', 'max:30'],
            'cart_item_ids' => ['nullable', 'array', 'min:1'],
            'cart_item_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại người nhận',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán',
            'payment_method.in' => 'Phương thức thanh toán chỉ hỗ trợ: cod, momo, ocb, paypal',
        ];
    }
}
