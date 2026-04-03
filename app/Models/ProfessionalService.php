<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProfessionalService extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'service_category',
        'service_name',
        'description',
        'price',
        'price_type',
        'service_areas',
        'is_active',
        'order_index',
    ];

    protected $casts = [
        'service_areas' => 'json',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'order_index' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('service_category', $category);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function isFree(): bool
    {
        return is_null($this->price) || $this->price == 0;
    }

    public function getFormattedPrice(): string
    {
        if ($this->isFree()) {
            return 'Gratuit';
        }

        $price = number_format($this->price, 0, '.', ' ');
        
        switch ($this->price_type) {
            case 'fixed':
                return $price . ' XAF';
            case 'percentage':
                return $price . '%';
            case 'hourly':
                return $price . ' XAF/heure';
            default:
                return $price . ' XAF';
        }
    }

    public function getServiceAreasArray(): array
    {
        return $this->service_areas ?? [];
    }

    public function servesLocation(string $location): bool
    {
        return in_array($location, $this->getServiceAreasArray());
    }
}
