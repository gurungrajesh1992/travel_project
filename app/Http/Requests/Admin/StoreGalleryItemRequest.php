<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreGalleryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gallery_category_id' => ['nullable', 'exists:gallery_categories,id'],
            'tour_id' => ['nullable', 'exists:tours,id'],
            'media_type' => ['required', 'in:image,video'],
            'file' => ['required_if:media_type,image', 'nullable', 'image', 'max:4096'],
            'video_url' => ['required_if:media_type,video', 'nullable', 'url'],
            'caption' => ['nullable', 'array'],
            'caption.en' => ['nullable', 'string', 'max:255'],
            'caption.ko' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ];
    }
}
