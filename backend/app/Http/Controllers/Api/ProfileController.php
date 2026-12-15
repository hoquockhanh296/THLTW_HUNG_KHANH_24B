<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use ApiResponse;

    /** GET /api/profile */
    public function show(Request $request): JsonResponse
    {
        return $this->success(
            new UserResource($request->user()),
            'Lấy thông tin cá nhân thành công'
        );
    }

    /** PUT|PATCH /api/profile */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:120',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'password' => ['sometimes', 'required', 'string', 'min:6'],
        ]);

        if ($validated !== []) {
            $user->update($validated);
        }

        return $this->success(
            new UserResource($user->fresh()),
            'Cập nhật thông tin cá nhân thành công'
        );
    }
}
