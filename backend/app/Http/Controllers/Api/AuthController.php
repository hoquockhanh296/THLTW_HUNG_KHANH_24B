<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    /** POST /api/auth/register */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        if (User::where('email', $validated['email'])->exists()) {
            return $this->json([
                'success' => false,
                'message' => 'Email đã tồn tại',
            ], 409);
        }

        $user = User::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => 'customer',
            'is_active' => true,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success([
            'user' => $user,
            'token' => $token,
        ], 'Đăng ký tài khoản thành công', 201);
    }

    /** POST /api/auth/login */
    public function login(Request $request): JsonResponse
    {
        return $this->attemptLogin($request, false);
    }

    /** POST /api/admin/login */
    public function adminLogin(Request $request): JsonResponse
    {
        return $this->attemptLogin($request, true);
    }

    /** GET /api/auth/me */
    public function me(Request $request): JsonResponse
    {
        return $this->success($request->user(), 'Lấy thông tin tài khoản thành công');
    }

    /** POST /api/auth/logout */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->success(null, 'Đăng xuất thành công');
    }

    private function attemptLogin(Request $request, bool $requireAdmin): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return $this->json([
                'success' => false,
                'message' => 'Email hoặc mật khẩu không đúng',
            ], 401);
        }

        if (!$user->is_active) {
            return $this->json([
                'success' => false,
                'message' => 'Tài khoản đã bị khóa',
            ], 403);
        }

        if ($requireAdmin && $user->role !== 'admin') {
            return $this->json([
                'success' => false,
                'message' => 'Bạn không có quyền truy cập trang quản trị',
            ], 403);
        }

        $token = $user->createToken($requireAdmin ? 'admin_token' : 'auth_token')->plainTextToken;

        return $this->success([
            'user' => $user,
            'token' => $token,
        ], 'Đăng nhập thành công');
    }
}
