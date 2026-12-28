<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required_without:payment_status',
                'string',
                Rule::in([
                    Order::STATUS_PENDING,      // Chưa xác nhận
                    Order::STATUS_CONFIRMED,    // Đã xác nhận
                    Order::STATUS_SHIPPING,     // Đang giao
                    Order::PAYMENT_STATUS_PAID, // Đã thanh toán
                    Order::STATUS_COMPLETED,    // Hoàn thành
                    Order::STATUS_CANCELLED,    // Đã hủy
                ]),
            ],
            'payment_status' => [
                'sometimes',
                'string',
                Rule::in([
                    Order::PAYMENT_STATUS_UNPAID,
                    Order::PAYMENT_STATUS_PENDING,
                    Order::PAYMENT_STATUS_PAID,
                    Order::PAYMENT_STATUS_FAILED,
                    Order::PAYMENT_STATUS_REFUNDED,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required_without' => 'Vui lòng chọn tình trạng đơn hàng hoặc trạng thái thanh toán.',
            'status.in' => 'Tình trạng đơn hàng chỉ hỗ trợ: pending (chưa xác nhận), confirmed (đã xác nhận), shipping (đang giao), paid (đã thanh toán), completed (hoàn thành), cancelled (đã hủy).',
            'payment_status.in' => 'Trạng thái thanh toán chỉ hỗ trợ: unpaid, pending, paid, failed, refunded.',
        ];
    }
}
