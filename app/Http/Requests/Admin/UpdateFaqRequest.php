<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'faq_category_id' => ['nullable', 'exists:faq_categories,id'],
            'question' => ['required', 'array'],
            'question.en' => ['required', 'string', 'max:255'],
            'question.ko' => ['nullable', 'string', 'max:255'],
            'answer' => ['required', 'array'],
            'answer.en' => ['required', 'string'],
            'answer.ko' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
            'status' => ['required', 'boolean'],
        ];
    }
}
