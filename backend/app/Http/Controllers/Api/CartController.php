<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Http\Traits\ApiResponse;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    use ApiResponse;

    /** GET /api/cart — Xem giỏ hàng */
    public function index(Request $request): JsonResponse
    {
        return $this->success(
            $this->cartPayload($request->user()->id),
            'Lấy giỏ hàng thành công'
        );
    }

    /** POST /api/cart — Thêm sản phẩm vào giỏ hàng */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $quantityToAdd = (int) ($validated['quantity'] ?? 1);
        $variant = ProductVariant::with('product')->find($validated['variant_id']);

        if (!$variant || !$variant->product || !$variant->product->is_active) {
            return $this->json([
                'success' => false,
                'message' => 'Sản phẩm hiện không khả dụng',
                'data' => null,
            ], 422);
        }

        $userId = $request->user()->id;
        $cartItem = CartItem::where('user_id', $userId)
            ->where('variant_id', $variant->id)
            ->first();

        $newQuantity = ($cartItem ? $cartItem->quantity : 0) + $quantityToAdd;

        if ($newQuantity > $variant->stock) {
            return $this->json([
                'success' => false,
                'message' => "Số lượng vượt quá tồn kho (còn {$variant->stock} sản phẩm)",
                'data' => null,
            ], 422);
        }

        $status = 200;
        if ($cartItem) {
            $cartItem->update(['quantity' => $newQuantity]);
        } else {
            CartItem::create([
                'user_id' => $userId,
                'variant_id' => $variant->id,
                'quantity' => $newQuantity,
            ]);
            $status = 201;
        }

        return $this->success(
            $this->cartPayload($userId),
            'Thêm vào giỏ hàng thành công',
            $status
        );
    }

    /** PUT|PATCH /api/cart/{id} — Sửa số lượng item trong giỏ hàng */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;
        $cartItem = CartItem::with('variant.product')
            ->where('user_id', $userId)
            ->find($id);

        if (!$cartItem) {
            return $this->notFound('Không tìm thấy sản phẩm trong giỏ hàng');
        }

        $variant = $cartItem->variant;
        if (!$variant || !$variant->product || !$variant->product->is_active) {
            return $this->json([
                'success' => false,
                'message' => 'Sản phẩm hiện không khả dụng',
                'data' => null,
            ], 422);
        }

        $newQuantity = (int) $validated['quantity'];
        if ($newQuantity > $variant->stock) {
            return $this->json([
                'success' => false,
                'message' => "Số lượng vượt quá tồn kho (còn {$variant->stock} sản phẩm)",
                'data' => null,
            ], 422);
        }

        $cartItem->update(['quantity' => $newQuantity]);

        return $this->success(
            $this->cartPayload($userId),
            'Cập nhật giỏ hàng thành công'
        );
    }

    /** DELETE /api/cart/{id} — Xóa 1 item khỏi giỏ hàng */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $cartItem = CartItem::where('user_id', $userId)->find($id);

        if (!$cartItem) {
            return $this->notFound('Không tìm thấy sản phẩm trong giỏ hàng');
        }

        $cartItem->delete();

        return $this->success(
            $this->cartPayload($userId),
            'Xóa sản phẩm khỏi giỏ hàng thành công'
        );
    }

    /** DELETE /api/cart — Xóa toàn bộ giỏ hàng */
    public function clear(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        CartItem::where('user_id', $userId)->delete();

        return $this->success(
            $this->cartPayload($userId),
            'Đã xóa toàn bộ giỏ hàng'
        );
    }

    /** POST /api/cart/sync — Lưu / đồng bộ toàn bộ giỏ hàng vào database */
    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['sometimes', 'string', Rule::in(['merge', 'replace'])],
            'items' => ['required', 'array'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $mode = $validated['mode'] ?? 'merge';
        $userId = $request->user()->id;

        // Gộp các item trùng variant_id trong cùng request
        $aggregated = [];
        foreach ($validated['items'] as $item) {
            $variantId = (int) $item['variant_id'];
            $aggregated[$variantId] = ($aggregated[$variantId] ?? 0) + (int) $item['quantity'];
        }

        $variants = ProductVariant::with('product')
            ->whereIn('id', array_keys($aggregated))
            ->get()
            ->keyBy('id');

        $existingItems = $mode === 'merge'
            ? CartItem::where('user_id', $userId)->get()->keyBy('variant_id')
            : collect();

        foreach ($aggregated as $variantId => $qty) {
            $variant = $variants->get($variantId);
            if (! $variant || ! $variant->product || ! $variant->product->is_active) {
                return $this->error('Có sản phẩm hiện không khả dụng trong giỏ hàng', 422);
            }

            $existingQty = $mode === 'merge' ? (int) ($existingItems->get($variantId)?->quantity ?? 0) : 0;
            $targetQty = $existingQty + $qty;

            if ($targetQty > $variant->stock) {
                return $this->error(
                    "Sản phẩm {$variant->product->name} ({$variant->size}/{$variant->color}) vượt quá tồn kho (còn {$variant->stock} sản phẩm)",
                    422
                );
            }

            $aggregated[$variantId] = $targetQty;
        }

        DB::transaction(function () use ($userId, $mode, $aggregated) {
            if ($mode === 'replace') {
                CartItem::where('user_id', $userId)->delete();
            }

            foreach ($aggregated as $variantId => $targetQty) {
                CartItem::updateOrCreate(
                    ['user_id' => $userId, 'variant_id' => $variantId],
                    ['quantity' => $targetQty]
                );
            }
        });

        return $this->success(
            $this->cartPayload($userId),
            'Lưu giỏ hàng thành công'
        );
    }

    private function cartPayload(int $userId): array
    {
        $items = CartItem::with('variant.product')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        $totalItems = $items->sum('quantity');
        $totalAmount = $items->sum(function (CartItem $item): int {
            $price = $item->variant?->product?->final_price ?? 0;

            return (int) $price * $item->quantity;
        });

        return [
            'items' => CartItemResource::collection($items),
            'total_items' => (int) $totalItems,
            'total_amount' => (int) $totalAmount,
        ];
    }
}
