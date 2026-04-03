<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'listing_type' => ['required', 'string', Rule::in(['sale', 'rent'])],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string'],
            'country_code' => ['required', 'string', 'size:2'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'surface_area' => ['required', 'numeric', 'min:0'],
            'rooms_count' => ['required', 'integer', 'min:1'],
            'bedrooms_count' => ['required', 'integer', 'min:0'],
            'bathrooms_count' => ['required', 'integer', 'min:0'],
            'property_type' => ['required', 'string', Rule::in(['apartment', 'house', 'villa', 'studio', 'loft'])],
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
