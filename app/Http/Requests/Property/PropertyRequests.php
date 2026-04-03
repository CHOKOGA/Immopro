<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de la création d'un bien immobilier.
 */
class CreatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->hasAnyRole(['owner', 'admin', 'agency']);
    }

    public function rules(): array
    {
        return [
            // Identification
            'title'           => 'required|string|min:10|max:150',
            'description'     => 'required|string|min:100|max:5000',
            'category_id'     => 'required|exists:property_categories,id',
            'listing_type'    => 'required|in:sale,rent',

            // Prix
            'price'           => 'required|numeric|min:100000', // minimum 100 000 XAF
            'currency'        => 'sometimes|string|size:3',
            'price_negotiable'=> 'sometimes|boolean',
            'charges_included'=> 'sometimes|boolean',

            // Caractéristiques physiques
            'surface_area'    => 'sometimes|numeric|min:1|max:100000',
            'rooms'           => 'sometimes|integer|min:0|max:100',
            'bedrooms'        => 'sometimes|integer|min:0|max:50',
            'bathrooms'       => 'sometimes|integer|min:0|max:50',
            'floor_number'    => 'sometimes|integer|min:-5|max:200',
            'total_floors'    => 'sometimes|integer|min:1|max:200',
            'parking_spaces'  => 'sometimes|integer|min:0|max:100',
            'construction_year'=> 'sometimes|integer|min:1800|max:' . (date('Y') + 5),

            // Localisation
            'address'         => 'required|string|max:255',
            'city'            => 'required|string|max:100',
            'district'        => 'sometimes|string|max:100',
            'country_code'    => 'sometimes|string|size:2',
            'latitude'        => 'sometimes|numeric|between:-90,90',
            'longitude'       => 'sometimes|numeric|between:-180,180',

            // Équipements
            'amenities'       => 'sometimes|array',
            'amenities.*'     => 'string|max:50',
            'features'        => 'sometimes|array',
            'features.*'      => 'string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'title.min'        => 'Le titre doit contenir au moins 10 caractères.',
            'description.min'  => 'La description doit contenir au moins 100 caractères.',
            'price.min'        => 'Le prix minimum est de 100 000 XAF.',
            'address.required' => 'L\'adresse est obligatoire.',
            'city.required'    => 'La ville est obligatoire.',
        ];
    }
}


/**
 * Validation de la mise à jour d'un bien.
 */
class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');
        return $property->owner_id === auth()->id() || auth()->user()->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'title'            => 'sometimes|string|min:10|max:150',
            'description'      => 'sometimes|string|min:100|max:5000',
            'category_id'      => 'sometimes|exists:property_categories,id',
            'listing_type'     => 'sometimes|in:sale,rent',
            'price'            => 'sometimes|numeric|min:100000',
            'currency'         => 'sometimes|string|size:3',
            'price_negotiable' => 'sometimes|boolean',
            'surface_area'     => 'sometimes|nullable|numeric|min:1',
            'rooms'            => 'sometimes|nullable|integer|min:0',
            'bedrooms'         => 'sometimes|nullable|integer|min:0',
            'bathrooms'        => 'sometimes|nullable|integer|min:0',
            'address'          => 'sometimes|string|max:255',
            'city'             => 'sometimes|string|max:100',
            'district'         => 'sometimes|nullable|string|max:100',
            'latitude'         => 'sometimes|nullable|numeric|between:-90,90',
            'longitude'        => 'sometimes|nullable|numeric|between:-180,180',
            'amenities'        => 'sometimes|array',
            'amenities.*'      => 'string|max:50',
            'features'         => 'sometimes|array',
            'features.*'       => 'string|max:50',
        ];
    }
}


/**
 * Validation de la recherche de biens.
 */
class SearchPropertyRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'q'             => 'sometimes|string|max:200',
            'listing_type'  => 'sometimes|in:sale,rent',
            'city'          => 'sometimes|string|max:100',
            'category_id'   => 'sometimes|integer|exists:property_categories,id',
            'price_min'     => 'sometimes|numeric|min:0',
            'price_max'     => 'sometimes|numeric|min:0|gte:price_min',
            'surface_min'   => 'sometimes|numeric|min:0',
            'bedrooms_min'  => 'sometimes|integer|min:0',
            'amenities'     => 'sometimes|array',
            'amenities.*'   => 'string',
            // Bounding box pour la carte
            'bounds.sw_lat' => 'sometimes|numeric|between:-90,90',
            'bounds.sw_lng' => 'sometimes|numeric|between:-180,180',
            'bounds.ne_lat' => 'sometimes|numeric|between:-90,90',
            'bounds.ne_lng' => 'sometimes|numeric|between:-180,180',
            'per_page'      => 'sometimes|integer|min:1|max:50',
        ];
    }
}


/**
 * Validation de l'upload de médias.
 */
class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');
        return $property->owner_id === auth()->id() || auth()->user()->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'file'       => [
                'required',
                'file',
                // Photos : max 10 Mo, vidéos : max 100 Mo
                function ($attribute, $value, $fail) {
                    $isImage = str_starts_with($value->getMimeType(), 'image/');
                    $isVideo = str_starts_with($value->getMimeType(), 'video/');
                    $isPdf   = $value->getMimeType() === 'application/pdf';

                    if (! $isImage && ! $isVideo && ! $isPdf) {
                        $fail('Format non supporté. Utilisez JPG, PNG, WebP, MP4 ou PDF.');
                    }

                    $maxSize = $isVideo ? 102400 : 10240; // KB
                    if ($value->getSize() > $maxSize * 1024) {
                        $fail($isVideo ? 'La vidéo ne doit pas dépasser 100 Mo.' : 'L\'image ne doit pas dépasser 10 Mo.');
                    }
                },
            ],
            'alt_text'   => 'sometimes|string|max:255',
            'sort_order' => 'sometimes|integer|min:0',
            'is_cover'   => 'sometimes|boolean',
        ];
    }
}
