<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponse;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    use ApiResponse;

    private const FREE_SHIPPING_THRESHOLD = 500000;
    private const DEFAULT_SHIPPING_FEE = 30000;

    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    /** GET /api/orders — Danh sách đơn hàng của user hiện tại */
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'coupon', 'latestPaymentTransaction'])
            ->where('user_id', $request->user()->id);

        $this->applyOrderFilters($query, $request);

        $orders = $query->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return $this->paginated(
            $orders->through(fn (Order $order) => (new OrderResource($order))->resolve()),
            'Lấy danh sách đơn hàng thành công'
        );
    }

    /** GET /api/orders/{id} — Chi tiết 1 đơn hàng */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['items', 'coupon', 'latestPaymentTransaction', 'user:id,full_name,email,phone']);

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $order = $query->find($id);
        if (! $order) {
            return $this->notFound('Không tìm thấy đơn hàng');
        }

        return $this->success(new OrderResource($order), 'Lấy chi tiết đơn hàng thành công');
    }

    /** POST /api/orders/checkout — Đặt hàng từ giỏ hàng và khởi tạo thanh toán */
    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $paymentMethod = $validated['payment_method'];

        $order = DB::transaction(function () use ($user, $validated, $paymentMethod): Order {
            $cartQuery = CartItem::with('variant.product')
                ->where('user_id', $user->id)
                ->lockForUpdate();

            if (! empty($validated['cart_item_ids'])) {
                $cartQuery->whereIn('id', $validated['cart_item_ids']);
            }

            $cartItems = $cartQuery->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Giỏ hàng trống hoặc không có sản phẩm được chọn'],
                ]);
            }

            $variantIds = $cartItems->pluck('variant_id')->unique()->values();
            $variants = ProductVariant::with('product')
                ->whereIn('id', $variantIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $orderItemsData = [];

            foreach ($cartItems as $cartItem) {
                $variant = $variants->get($cartItem->variant_id);
                $product = $variant?->product;

                if (! $variant || ! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => ['Có sản phẩm trong giỏ hàng hiện không còn khả dụng'],
                    ]);
                }

                if ($cartItem->quantity > $variant->stock) {
                    throw ValidationException::withMessages([
                        'cart' => ["Sản phẩm {$product->name} ({$variant->size}/{$variant->color}) chỉ còn {$variant->stock} sản phẩm"],
                    ]);
                }

                $unitPrice = (int) $product->final_price;
                $subtotal += $unitPrice * $cartItem->quantity;

                $orderItemsData[] = [
                    'variant' => $variant,
                    'product_name' => $product->name,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'price' => $unitPrice,
                    'quantity' => $cartItem->quantity,
                ];
            }

            [$coupon, $discount] = $this->resolveCoupon(
                $validated['coupon_code'] ?? null,
                $subtotal
            );

            $shippingFee = $subtotal >= self::FREE_SHIPPING_THRESHOLD
                ? 0
                : self::DEFAULT_SHIPPING_FEE;

            $total = max(0, $subtotal - $discount + $shippingFee);

            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $user->id,
                'receiver_name' => $validated['receiver_name'],
                'receiver_phone' => $validated['receiver_phone'],
                'shipping_address' => $validated['shipping_address'],
                'note' => $validated['note'] ?? null,
                'coupon_id' => $coupon?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentMethod === Order::PAYMENT_COD
                    ? Order::PAYMENT_STATUS_UNPAID
                    : Order::PAYMENT_STATUS_PENDING,
                'status' => Order::STATUS_PENDING,
            ]);

            foreach ($orderItemsData as $itemData) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'variant_id' => $itemData['variant']->id,
                    'product_name' => $itemData['product_name'],
                    'size' => $itemData['size'],
                    'color' => $itemData['color'],
                    'price' => $itemData['price'],
                    'quantity' => $itemData['quantity'],
                ]);

                $itemData['variant']->decrement('stock', $itemData['quantity']);
            }

            if ($coupon) {
                $coupon->increment('used_count');
            }

            CartItem::whereIn('id', $cartItems->pluck('id'))->delete();

            return $order;
        });

        $payment = $this->paymentService->initiatePayment($order);
        $order->load(['items', 'coupon', 'latestPaymentTransaction']);

        return $this->success([
            'order' => new OrderResource($order),
            'payment' => $payment,
        ], 'Đặt hàng thành công', 201);
    }

    /** POST /api/orders/{id}/cancel — Hủy đơn hàng (chỉ khi đang pending và chưa thanh toán) */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $order = DB::transaction(function () use ($user, $id): ?Order {
            $query = Order::with('items')->lockForUpdate();
            if ($user->role !== 'admin') {
                $query->where('user_id', $user->id);
            }

            $order = $query->find($id);
            if (! $order) {
                return null;
            }

            if ($order->status !== Order::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['Chỉ có thể hủy đơn hàng đang ở trạng thái chờ xử lý'],
                ]);
            }

            if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
                throw ValidationException::withMessages([
                    'payment_status' => ['Đơn hàng đã thanh toán, vui lòng liên hệ quản trị viên để hoàn tiền'],
                ]);
            }

            foreach ($order->items as $item) {
                if ($item->variant_id) {
                    ProductVariant::where('id', $item->variant_id)->increment('stock', $item->quantity);
                }
            }

            if ($order->coupon_id) {
                Coupon::where('id', $order->coupon_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            $order->update([
                'status' => Order::STATUS_CANCELLED,
            ]);

            $order->paymentTransactions()
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            return $order;
        });

        if (! $order) {
            return $this->notFound('Không tìm thấy đơn hàng');
        }

        $order->load(['items', 'coupon', 'latestPaymentTransaction']);

        return $this->success(new OrderResource($order), 'Hủy đơn hàng thành công');
    }

    /** GET /api/admin/orders — Admin xem tất cả đơn hàng */
    public function adminIndex(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'coupon', 'latestPaymentTransaction']);
        $this->applyOrderFilters($query, $request);

        if ($request->filled('order_code')) {
            $query->where('order_code', 'like', '%' . $request->query('order_code') . '%');
        }

        $orders = $query->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return $this->paginated(
            $orders->through(fn (Order $order) => (new OrderResource($order))->resolve()),
            'Lấy danh sách đơn hàng thành công'
        );
    }

    /** PATCH /api/admin/orders/{id}/status — Admin cập nhật trạng thái đơn hàng / thanh toán */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'sometimes',
                'string',
                Rule::in([
                    Order::STATUS_PENDING,
                    Order::STATUS_CONFIRMED,
                    Order::STATUS_SHIPPING,
                    Order::STATUS_COMPLETED,
                    Order::STATUS_CANCELLED,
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
        ]);

        $order = Order::find($id);
        if (! $order) {
            return $this->notFound('Không tìm thấy đơn hàng');
        }

        $updates = $validated;
        if (($validated['payment_status'] ?? null) === Order::PAYMENT_STATUS_PAID && ! $order->paid_at) {
            $updates['paid_at'] = now();
        }

        $order->update($updates);
        $order->load(['items', 'coupon', 'latestPaymentTransaction']);

        return $this->success(new OrderResource($order), 'Cập nhật trạng thái đơn hàng thành công');
    }

    private function applyOrderFilters($query, Request $request): void
    {
        if ($request->filled('status')) {
            $status = $request->query('status');
            if ($status === Order::PAYMENT_STATUS_PAID) {
                $query->where('payment_status', Order::PAYMENT_STATUS_PAID);
            } else {
                $query->where('status', $status);
            }
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->query('payment_method'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->query('payment_status'));
        }
        if ($request->filled('q')) {
            $keyword = '%' . $request->query('q') . '%';
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->where('order_code', 'like', $keyword)
                    ->orWhere('receiver_name', 'like', $keyword)
                    ->orWhere('receiver_phone', 'like', $keyword);
            });
        }
    }

    /**
     * Kiểm tra và tính giảm giá cho mã coupon.
     *
     * @return array{0: ?Coupon, 1: int}
     */
    private function resolveCoupon(?string $code, int $subtotal): array
    {
        if (! $code) {
            return [null, 0];
        }

        $coupon = Coupon::where('code', trim($code))->lockForUpdate()->first();
        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Mã giảm giá không tồn tại hoặc đã ngừng áp dụng'],
            ]);
        }

        $today = now()->toDateString();
        if (($coupon->start_date && $today < $coupon->start_date->toDateString())
            || ($coupon->end_date && $today > $coupon->end_date->toDateString())) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Mã giảm giá đã hết hạn hoặc chưa tới thời gian áp dụng'],
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Mã giảm giá đã hết lượt sử dụng'],
            ]);
        }

        if ($subtotal < $coupon->min_order) {
            throw ValidationException::withMessages([
                'coupon_code' => ["Đơn hàng tối thiểu {$coupon->min_order}đ để áp dụng mã giảm giá này"],
            ]);
        }

        return [$coupon, $coupon->calculateDiscount($subtotal)];
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'DH' . now()->format('ymd') . Str::upper(Str::random(6));
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
