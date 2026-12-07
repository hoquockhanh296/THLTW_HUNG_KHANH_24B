<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/categories
     * Tham số: page, per_page, q (tìm theo tên), parent_id, root=1 (chỉ danh mục cha)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Category::query()->withCount('products');

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->query('q') . '%');
        }

        if ($request->query('root') === '1') {
            $query->whereNull('parent_id');
        } elseif ($request->filled('parent_id')) {
            $query->where('parent_id', (int) $request->query('parent_id'));
        }

        $categories = $query->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return $this->paginated($categories, 'Lấy danh sách danh mục thành công');
    }

    /** GET /api/categories/{id} */
    public function showById(int $id): JsonResponse
    {
        $category = $this->detailQuery()->find($id);

        return $category
            ? $this->success($category, 'Lấy chi tiết danh mục thành công')
            : $this->notFound('Không tìm thấy danh mục có id = ' . $id);
    }

    /** GET /api/categories/slug/{slug} */
    public function showBySlug(string $slug): JsonResponse
    {
        $category = $this->detailQuery()->where('slug', $slug)->first();

        return $category
            ? $this->success($category, 'Lấy chi tiết danh mục thành công')
            : $this->notFound('Không tìm thấy danh mục có slug = ' . $slug);
    }

    private function detailQuery()
    {
        return Category::with([
            'parent:id,name,slug',
            'children:id,parent_id,name,slug',
        ])->withCount('products');
    }
}
