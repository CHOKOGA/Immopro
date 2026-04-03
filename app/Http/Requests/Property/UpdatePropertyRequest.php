<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'listing_type' => ['sometimes', 'string', Rule::in(['sale', 'rent'])],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'address' => ['sometimes', 'string'],
            'city' => ['sometimes', 'string'],
            'country_code' => ['sometimes', 'string', 'size:2'],
            'latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'surface_area' => ['sometimes', 'numeric', 'min:0'],
            'rooms_count' => ['sometimes', 'integer', 'min:1'],
            'bedrooms_count' => ['sometimes', 'integer', 'min:0'],
            'bathrooms_count' => ['sometimes', 'integer', 'min:0'],
            'property_type' => ['sometimes', 'string', Rule::in(['apartment', 'house', 'villa', 'studio', 'loft'])],
            'year_built' => ['nullable', 'integer', 'min:1800', 'max:' . date('Y')],
            'is_furnished' => ['boolean'],
            'has_parking' => ['boolean'],
            'has_pool' => ['boolean'],
            'has_garden' => ['boolean'],
            'energy_rating' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E', 'F', 'G'])],
            'features' => ['array'],
            'features.*' => ['string'],
        ];
    }
}
