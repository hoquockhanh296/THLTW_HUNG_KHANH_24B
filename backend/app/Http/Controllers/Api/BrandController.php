<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    use ApiResponse;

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
}
