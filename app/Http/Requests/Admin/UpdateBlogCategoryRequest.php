<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlogCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:100'],
            'name.ko' => ['nullable', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('blog_categories', 'slug')->ignore($this->route('blog_category'))],
        ];
    }
}
