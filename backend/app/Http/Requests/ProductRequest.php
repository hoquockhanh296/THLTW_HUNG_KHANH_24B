<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
            'category_id' => [$isUpdate ? 'sometimes' : 'required', 'required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => [$isUpdate ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                $id ? Rule::unique('products', 'slug')->ignore($id) : 'unique:products,slug',
            ],
            'description' => ['nullable', 'string'],
            'price' => [$isUpdate ? 'sometimes' : 'required', 'required', 'integer', 'min:0'],
            'sale_price' => $isUpdate
                ? ['nullable', 'integer', 'min:0']
                : ['nullable', 'integer', 'min:0', 'lte:price'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['nam', 'nu', 'unisex'])],
            'is_featured' => [$isUpdate ? 'sometimes' : 'nullable', 'boolean'],
            'is_active' => [$isUpdate ? 'sometimes' : 'nullable', 'boolean'],
        ];
    }
}
