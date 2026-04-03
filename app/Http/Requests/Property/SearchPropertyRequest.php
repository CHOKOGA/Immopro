<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'listing_type' => ['nullable', 'string', Rule::in(['sale', 'rent'])],
            'property_type' => ['nullable', 'string', Rule::in(['apartment', 'house', 'villa', 'studio', 'loft'])],
            'city' => ['nullable', 'string'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_surface' => ['nullable', 'numeric', 'min:0'],
            'max_surface' => ['nullable', 'numeric', 'min:0'],
            'min_rooms' => ['nullable', 'integer', 'min:1'],
            'max_rooms' => ['nullable', 'integer', 'min:1'],
            'min_bedrooms' => ['nullable', 'integer', 'min:0'],
            'max_bedrooms' => ['nullable', 'integer', 'min:0'],
            'is_furnished' => ['boolean'],
            'has_parking' => ['boolean'],
            'has_pool' => ['boolean'],
            'has_garden' => ['boolean'],
            'energy_rating' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E', 'F', 'G'])],
            'sort_by' => ['nullable', 'string', Rule::in(['price_asc', 'price_desc', 'surface_asc', 'surface_desc', 'created_at_desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
