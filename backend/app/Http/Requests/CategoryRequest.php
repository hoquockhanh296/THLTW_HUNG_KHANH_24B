<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $parentRules = ['nullable', 'integer', 'exists:categories,id'];
        if ($id) {
            $parentRules[] = Rule::notIn([$id]);
        }

        return [
            'parent_id' => $parentRules,
            'name' => [$isUpdate ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                $id ? Rule::unique('categories', 'slug')->ignore($id) : 'unique:categories,slug',
            ],
            'description' => ['nullable', 'string'],
        ];
    }
}
