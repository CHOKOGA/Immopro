<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class UserPreference extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'search_purpose',
        'property_types',
        'price_min',
        'price_max',
        'surface_min',
        'surface_max',
        'bedrooms_min',
        'bedrooms_max',
        'features',
        'locations',
        'excluded_locations',
        'services_offered',
        'target_markets',
        'working_hours',
        'languages',
        'email_notifications',
        'sms_notifications',
        'push_notifications',
        'notification_types',
        'profile_visibility',
        'show_contact_info',
        'allow_direct_messages',
    ];

    protected $casts = [
        'property_types' => 'json',
        'features' => 'json',
        'locations' => 'json',
        'excluded_locations' => 'json',
        'services_offered' => 'json',
        'target_markets' => 'json',
        'working_hours' => 'json',
        'languages' => 'json',
        'notification_types' => 'json',
        'price_min' => 'decimal:2',
        'price_max' => 'decimal:2',
        'surface_min' => 'decimal:2',
        'surface_max' => 'decimal:2',
        'bedrooms_min' => 'integer',
        'bedrooms_max' => 'integer',
        'email_notifications' => 'boolean',
        'sms_notifications' => 'boolean',
        'push_notifications' => 'boolean',
        'show_contact_info' => 'boolean',
        'allow_direct_messages' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPropertyTypesArray(): array
    {
        return $this->property_types ?? [];
    }

    public function getLocationsArray(): array
    {
        return $this->locations ?? [];
    }

    public function getFeaturesArray(): array
    {
        return $this->features ?? [];
    }

    public function hasPropertyType(string $type): bool
    {
        return in_array($type, $this->getPropertyTypesArray());
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->getFeaturesArray());
    }

    public function isWithinBudget(float $price): bool
    {
        if ($this->price_min && $price < $this->price_min) {
            return false;
        }
        if ($this->price_max && $price > $this->price_max) {
            return false;
        }
        return true;
    }

    public function isWithinSurface(float $surface): bool
    {
        if ($this->surface_min && $surface < $this->surface_min) {
            return false;
        }
        if ($this->surface_max && $surface > $this->surface_max) {
            return false;
        }
        return true;
    }
}
