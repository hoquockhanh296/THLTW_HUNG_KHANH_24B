<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Traits\ApiResponse;
use App\Http\Traits\HandlesSoftDeletes;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    use ApiResponse;
    use HandlesSoftDeletes;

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

    /** POST /api/products */
    public function store(ProductRequest $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['nam', 'nu', 'unisex'])],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        if (Product::withTrashed()->where('slug', $validated['slug'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Sản phẩm đã có',
            ], 409);
        }
        $validated['is_featured'] = $validated['is_featured'] ?? false;
        $validated['is_active'] = $validated['is_active'] ?? true;

        $product = Product::create($validated);

        return $this->success(
            new ProductResource($product->load(['category:id,name,slug', 'brand:id,name,slug'])),
            'Thêm sản phẩm thành công',
            201
        );
    }

    /** PUT|PATCH /api/products/{id} */
    public function update(ProductRequest $request, int $id): JsonResponse
    {
        $product = Product::find($id);
        if (!$product) {
            return $this->notFound('Không tìm thấy sản phẩm có id = ' . $id);
        }

        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($id)],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'sale_price' => ['nullable', 'integer', 'min:0'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['nam', 'nu', 'unisex'])],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['name']) && !array_key_exists('slug', $validated)) {
            $validated['slug'] = Str::slug($validated['name']);
            $this->ensureUniqueSlug(Product::class, $validated['slug'], $id);
        }

        if (isset($validated['slug']) && Product::withTrashed()->where('slug', $validated['slug'])->where('id', '!=', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Sản phẩm đã có',
            ], 409);
        }

        $product->update($validated);

        return $this->success(
            $product->fresh(['category:id,name,slug', 'brand:id,name,slug']),
            'Cập nhật sản phẩm thành công'
        );
    }

    /** GET /api/products/trash */
    public function trash(Request $request): JsonResponse
    {
        $query = Product::onlyTrashed()->with([
            'category' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug'),
            'brand' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug'),
        ]);

        return $this->performTrashIndex($request, $query, 'sản phẩm');
    }

    /** DELETE /api/products/{id} */
    public function destroy(int $id): JsonResponse
    {
        return $this->performSoftDelete(Product::class, $id, 'sản phẩm');
    }

    /** DELETE /api/products/{id}/force */
    public function forceDelete(int $id): JsonResponse
    {
        return $this->performForceDelete(Product::class, $id, 'sản phẩm');
    }

    /** POST /api/products/{id}/restore */
    public function restore(int $id): JsonResponse
    {
        $product = Product::onlyTrashed()->find($id);
        if (!$product) {
            return $this->notFound('Không tìm thấy sản phẩm trong thùng rác với id = ' . $id);
        }

        $product->restore();

        return $this->success(
            $product->fresh(['category:id,name,slug', 'brand:id,name,slug']),
            'Khôi phục sản phẩm thành công'
        );
    }

    private function detailQuery()
    {
        return Product::with(['category:id,name,slug', 'brand:id,name,slug,logo'])
            ->where('is_active', 1);
    }
}
