<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Traits\ApiResponse;
use App\Http\Traits\HandlesSoftDeletes;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    use ApiResponse;
    use HandlesSoftDeletes;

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

    /** POST /api/categories */
    public function store(CategoryRequest $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:categories,slug'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $this->ensureUniqueSlug(Category::class, $validated['slug']);

        $category = Category::create($validated);

        return $this->success(new CategoryResource($category), 'Thêm danh mục thành công', 201);
    }

    /** PUT|PATCH /api/categories/{id} */
    public function update(CategoryRequest $request, int $id): JsonResponse
    {
        $category = Category::find($id);
        if (!$category) {
            return $this->notFound('Không tìm thấy danh mục có id = ' . $id);
        }

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn([$id])],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['nullable', 'string'],
        ]);

        if (isset($validated['name']) && !array_key_exists('slug', $validated)) {
            $validated['slug'] = Str::slug($validated['name']);
            $this->ensureUniqueSlug(Category::class, $validated['slug'], $id);
        }

        $category->update($validated);

        return $this->success(new CategoryResource($category->fresh()), 'Cập nhật danh mục thành công');
    }

    /** GET /api/categories/trash */
    public function trash(Request $request): JsonResponse
    {
        $query = Category::onlyTrashed()
            ->with(['parent' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug')])
            ->withCount('products');

        return $this->performTrashIndex($request, $query, 'danh mục');
    }

    /** DELETE /api/categories/{id} */
    public function destroy(int $id): JsonResponse
    {
        return $this->performSoftDelete(Category::class, $id, 'danh mục');
    }

    /** DELETE /api/categories/{id}/force */
    public function forceDelete(int $id): JsonResponse
    {
        return $this->performForceDelete(Category::class, $id, 'danh mục', function (Category $category) {
            if ($category->products()->withTrashed()->exists()) {
                return $this->error('Không thể xóa vĩnh viễn danh mục đang có sản phẩm.', 409);
            }

            return null;
        });
    }

    /** GET /api/categories/trash */
    public function trash(): JsonResponse
    {
        $categories = Category::onlyTrashed()
            ->latest('deleted_at')
            ->get();

        return $this->success(CategoryResource::collection($categories), 'Lấy danh sách danh mục đã xóa thành công');
    }

    /** POST /api/categories/{id}/restore */
    public function restore(int $id): JsonResponse
    {
        $category = Category::onlyTrashed()->find($id);
        if (!$category) {
            return $this->notFound('Không tìm thấy danh mục trong thùng rác với id = ' . $id);
        }

        $category->restore();

        return $this->success(new CategoryResource($category->fresh()), 'Khôi phục danh mục thành công');
    }

    private function detailQuery()
    {
        return Category::with([
            'parent:id,name,slug',
            'children:id,parent_id,name,slug',
        ])->withCount('products');
    }
}
