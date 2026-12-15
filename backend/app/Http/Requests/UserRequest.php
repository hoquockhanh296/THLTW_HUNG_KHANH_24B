<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'full_name' => [$isUpdate ? 'sometimes' : 'required', 'required', 'string', 'max:100'],
            'email' => [
                $isUpdate ? 'sometimes' : 'required',
                'required',
                'email',
                'max:120',
                $id ? Rule::unique('users', 'email')->ignore($id) : 'unique:users,email',
            ],
            'password' => [$isUpdate ? 'sometimes' : 'required', $isUpdate ? 'nullable' : 'required', 'string', 'min:6'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in(['customer', 'admin'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
