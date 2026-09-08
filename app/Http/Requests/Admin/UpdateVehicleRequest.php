<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_type_id' => ['nullable', 'exists:vehicle_types,id'],
            'destination_id' => ['nullable', 'exists:destinations,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('vehicles', 'slug')->ignore($this->route('vehicle'))],
            'short_description' => ['nullable', 'array'],
            'short_description.en' => ['nullable', 'string', 'max:500'],
            'short_description.ko' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ko' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:1'],
            'transmission' => ['nullable', 'string', 'max:20'],
            'price_per_day' => ['required', 'numeric', 'min:0'],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
            'is_featured' => ['required', 'boolean'],
            'status' => ['required', 'boolean'],
        ];
    }
}
