<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'listing_type' => $this->listing_type,
            'price' => $this->price,
            'currency' => $this->currency,
            'address' => $this->address,
            'city' => $this->city,
            'country_code' => $this->country_code,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'surface_area' => $this->surface_area,
            'rooms_count' => $this->rooms_count,
            'bedrooms_count' => $this->bedrooms_count,
            'bathrooms_count' => $this->bathrooms_count,
            'property_type' => $this->property_type,
            'year_built' => $this->year_built,
            'is_furnished' => $this->is_furnished,
            'has_parking' => $this->has_parking,
            'has_pool' => $this->has_pool,
            'has_garden' => $this->has_garden,
            'energy_rating' => $this->energy_rating,
            'features' => $this->features,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'views_count' => $this->views_count,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // Relations
            'owner' => $this->whenLoaded('owner', fn() => [
                'id' => $this->owner->id,
                'first_name' => $this->owner->first_name,
                'last_name' => $this->owner->last_name,
                'avatar_url' => $this->owner->avatar_url,
            ]),
            
            'media' => $this->whenLoaded('media', fn() => $this->media->map(fn($media) => [
                'id' => $media->id,
                'url' => $media->url,
                'type' => $media->type,
                'description' => $media->description,
                'order' => $media->order,
            ])),
        ];
    }
}
