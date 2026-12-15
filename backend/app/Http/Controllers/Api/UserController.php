<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/users
     * Tham số: page, per_page, q (tìm theo tên, email, sđt), role, is_active
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        if ($request->filled('q')) {
            $keyword = '%' . $request->query('q') . '%';
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->where('full_name', 'like', $keyword)
                    ->orWhere('email', 'like', $keyword)
                    ->orWhere('phone', 'like', $keyword);
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $users = $query->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return $this->paginated($users, 'Lấy danh sách người dùng thành công');
    }

    /** GET /api/users/{id} */
    public function show(int $id): JsonResponse
    {
        $user = User::find($id);

        return $user
            ? $this->success(new UserResource($user), 'Lấy chi tiết người dùng thành công')
            : $this->notFound('Không tìm thấy người dùng có id = ' . $id);
    }

    /** POST /api/users */
    public function store(UserRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['role'] = $validated['role'] ?? 'customer';
        $validated['is_active'] = $validated['is_active'] ?? true;

        $user = User::create($validated);

        return $this->success(new UserResource($user), 'Thêm người dùng thành công', 201);
    }

    /** PUT|PATCH /api/users/{id} */
    public function update(UserRequest $request, int $id): JsonResponse
    {
        $user = User::find($id);
        if (!$user) {
            return $this->notFound('Không tìm thấy người dùng có id = ' . $id);
        }

        $validated = $request->validated();
        if (array_key_exists('password', $validated) && ($validated['password'] === null || $validated['password'] === '')) {
            unset($validated['password']);
        }

        if ($validated !== []) {
            $user->update($validated);
        }

        return $this->success(new UserResource($user->fresh()), 'Cập nhật người dùng thành công');
    }

    /** DELETE /api/users/{id} */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = User::find($id);
        if (!$user) {
            return $this->notFound('Không tìm thấy người dùng có id = ' . $id);
        }

        if ($request->user()?->id === $user->id) {
            return $this->json([
                'success' => false,
                'message' => 'Không thể tự xóa tài khoản đang đăng nhập',
                'data' => null,
            ], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return $this->success(null, 'Xóa người dùng thành công');
    }
}
