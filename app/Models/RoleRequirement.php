<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoleRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'role',
        'requirement_type',
        'requirement_key',
        'requirement_name',
        'description',
        'is_required',
        'priority',
        'validation_rules',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'validation_rules' => 'json',
    ];

    public function scopeByRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('requirement_type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    public function scopeOptional($query)
    {
        return $query->where('is_required', false);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function getValidationRulesArray(): array
    {
        if (is_string($this->validation_rules)) {
            return json_decode($this->validation_rules, true) ?? [];
        }
        if (is_array($this->validation_rules)) {
            return $this->validation_rules;
        }
        return [];
    }

    public function isCritical(): bool
    {
        return $this->priority === 'critical';
    }

    public function isHigh(): bool
    {
        return $this->priority === 'high';
    }

    public function isMedium(): bool
    {
        return $this->priority === 'medium';
    }

    public function isLow(): bool
    {
        return $this->priority === 'low';
    }

    public static function getForRole(string $role): \Illuminate\Database\Eloquent\Collection
    {
        return static::byRole($role)->active()->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low')")->get();
    }

    public static function getRequiredForRole(string $role): \Illuminate\Database\Eloquent\Collection
    {
        return static::byRole($role)->active()->required()->get();
    }

    public static function getDocumentsForRole(string $role): \Illuminate\Database\Eloquent\Collection
    {
        return static::byRole($role)->byType('document')->active()->get();
    }

    public static function getFieldsForRole(string $role): \Illuminate\Database\Eloquent\Collection
    {
        return static::byRole($role)->byType('field')->active()->get();
    }
}
