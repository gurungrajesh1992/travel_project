<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'exists:categories,id'],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:150'],
            'name.ko' => ['nullable', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', \Illuminate\Validation\Rule::unique('categories', 'slug')->ignore($this->route('category'))],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ko' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'sort_order' => ['nullable', 'integer'],
            'status' => ['required', 'boolean'],
        ];
    }
}
