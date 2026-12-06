<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/products
     * Tham số: page, per_page, q, category (slug), brand (slug),
     *          gender (nam|nu|unisex), is_featured (1|0),
     *          min_price, max_price,
     *          sort (newest|price_asc|price_desc|name_asc)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['category:id,name,slug', 'brand:id,name,slug'])
            ->where('is_active', 1);

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->query('q') . '%');
        }

        // Lọc theo slug danh mục (gồm cả danh mục con của nó)
        if ($request->filled('category')) {
            $slug = $request->query('category');
            $query->whereHas('category', function ($q) use ($slug) {
                $q->where('slug', $slug)
                    ->orWhereHas('parent', fn ($p) => $p->where('slug', $slug));
            });
        }

        if ($request->filled('brand')) {
            $slug = $request->query('brand');
            $query->whereHas('brand', fn ($q) => $q->where('slug', $slug));
        }

        if (in_array($request->query('gender'), ['nam', 'nu', 'unisex'], true)) {
            $query->where('gender', $request->query('gender'));
        }

        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured') ? 1 : 0);
        }

        // Lọc theo giá bán thực tế (ưu tiên giá khuyến mãi)
        if ($request->filled('min_price')) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [(int) $request->query('min_price')]);
        }
        if ($request->filled('max_price')) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [(int) $request->query('max_price')]);
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderByDesc('id'),
        };

        $products = $query->paginate($this->perPage($request))->withQueryString();

        return $this->paginated($products, 'Lấy danh sách sản phẩm thành công');
    }

    /** GET /api/products/{id} */
    public function showById(int $id): JsonResponse
    {
        $product = $this->detailQuery()->find($id);

        return $product
            ? $this->success($product, 'Lấy chi tiết sản phẩm thành công')
            : $this->notFound('Không tìm thấy sản phẩm có id = ' . $id);
    }

    /** GET /api/products/slug/{slug} */
    public function showBySlug(string $slug): JsonResponse
    {
        $product = $this->detailQuery()->where('slug', $slug)->first();

        return $product
            ? $this->success($product, 'Lấy chi tiết sản phẩm thành công')
            : $this->notFound('Không tìm thấy sản phẩm có slug = ' . $slug);
    }

    private function detailQuery()
    {
        return Product::with(['category:id,name,slug', 'brand:id,name,slug,logo'])
            ->where('is_active', 1);
    }
}
