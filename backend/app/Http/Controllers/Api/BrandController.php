<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Http\Traits\ApiResponse;
use App\Http\Traits\HandlesSoftDeletes;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    use ApiResponse;
    use HandlesSoftDeletes;

    /**
     * GET /api/brands
     * Tham số: page, per_page, q (tìm theo tên)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Brand::query()->where('is_active', 1)->withCount('products');

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->query('q') . '%');
        }

        $brands = $query->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return $this->paginated($brands, 'Lấy danh sách thương hiệu thành công');
    }

    /** GET /api/brands/{id} */
    public function showById(int $id): JsonResponse
    {
        $brand = Brand::where('is_active', 1)->withCount('products')->find($id);

        return $brand
            ? $this->success($brand, 'Lấy chi tiết thương hiệu thành công')
            : $this->notFound('Không tìm thấy thương hiệu có id = ' . $id);
    }

    /** GET /api/brands/slug/{slug} */
    public function showBySlug(string $slug): JsonResponse
    {
        $brand = Brand::where('is_active', 1)->withCount('products')
            ->where('slug', $slug)->first();

        return $brand
            ? $this->success($brand, 'Lấy chi tiết thương hiệu thành công')
            : $this->notFound('Không tìm thấy thương hiệu có slug = ' . $slug);
    }

    /** POST /api/brands */
    public function store(BrandRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $this->ensureUniqueSlug(Brand::class, $validated['slug']);
        $validated['is_active'] = $validated['is_active'] ?? true;

        $brand = Brand::create($validated);

        return $this->success(new BrandResource($brand), 'Thêm thương hiệu thành công', 201);
    }

    /** PUT|PATCH /api/brands/{id} */
    public function update(BrandRequest $request, int $id): JsonResponse
    {
        $brand = Brand::find($id);
        if (!$brand) {
            return $this->notFound('Không tìm thấy thương hiệu có id = ' . $id);
        }

        $validated = $request->validated();

        if (isset($validated['name']) && !array_key_exists('slug', $validated)) {
            $validated['slug'] = Str::slug($validated['name']);
            $this->ensureUniqueSlug(Brand::class, $validated['slug'], $id);
        }

        $brand->update($validated);

        return $this->success(new BrandResource($brand->fresh()), 'Cập nhật thương hiệu thành công');
    }

    /** GET /api/brands/trash */
    public function trash(Request $request): JsonResponse
    {
        $query = Brand::onlyTrashed()->withCount('products');

        return $this->performTrashIndex($request, $query, 'thương hiệu');
    }

    /** DELETE /api/brands/{id} */
    public function destroy(int $id): JsonResponse
    {
        return $this->performSoftDelete(Brand::class, $id, 'thương hiệu');
    }

    /** DELETE /api/brands/{id}/force */
    public function forceDelete(int $id): JsonResponse
    {
        return $this->performForceDelete(Brand::class, $id, 'thương hiệu');
    }

    /** GET /api/brands/trash */
    public function trash(): JsonResponse
    {
        $brands = Brand::onlyTrashed()
            ->latest('deleted_at')
            ->get();

        return $this->success(BrandResource::collection($brands), 'Lấy danh sách thương hiệu đã xóa thành công');
    }

    /** POST /api/brands/{id}/restore */
    public function restore(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->find($id);
        if (!$brand) {
            return $this->notFound('Không tìm thấy thương hiệu trong thùng rác với id = ' . $id);
        }

        $brand->restore();

        return $this->success(new BrandResource($brand->fresh()), 'Khôi phục thương hiệu thành công');
    }
}
