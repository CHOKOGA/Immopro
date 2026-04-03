<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Modèle SubscriptionPlan — Plan d'abonnement SaaS.
 */
class SubscriptionPlan extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'target_role',
        'price_monthly', 'price_yearly', 'currency',
        'max_properties', 'max_photos_per_property', 'max_videos_per_property',
        'max_agents', 'boost_credits_monthly',
        'has_analytics', 'has_priority_review', 'has_api_access', 'has_dedicated_support',
        'trial_days', 'commission_discount_pct', 'features', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly'           => 'float',
            'price_yearly'            => 'float',
            'commission_discount_pct' => 'float',
            'has_analytics'           => 'boolean',
            'has_priority_review'     => 'boolean',
            'has_api_access'          => 'boolean',
            'has_dedicated_support'   => 'boolean',
            'is_active'               => 'boolean',
            'features'                => 'array',
        ];
    }

    /** Vérifie si une limite est illimitée. */
    public function isUnlimited(string $field): bool
    {
        return $this->{$field} === -1;
    }

    /** Remise annuelle en pourcentage. */
    public function getYearlyDiscountPctAttribute(): float
    {
        if ($this->price_monthly <= 0) return 0;
        $monthlyEquiv = $this->price_monthly * 12;
        return $monthlyEquiv > 0
            ? round((($monthlyEquiv - $this->price_yearly) / $monthlyEquiv) * 100, 0)
            : 0;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class, 'plan_id');
    }
}


/**
 * Modèle UserSubscription — Abonnement actif d'un utilisateur.
 *
 * @property string  $id
 * @property string  $user_id
 * @property int     $plan_id
 * @property string  $status   trial|active|past_due|cancelled|expired|paused
 * @property bool    $auto_renew
 * @property \Carbon\Carbon $current_period_end
 */
class UserSubscription extends Model
{
    use HasUuids;

    const STATUS_TRIAL     = 'trial';
    const STATUS_ACTIVE    = 'active';
    const STATUS_PAST_DUE  = 'past_due';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_EXPIRED   = 'expired';
    const STATUS_PAUSED    = 'paused';

    protected $fillable = [
        'user_id', 'plan_id', 'status', 'billing_cycle',
        'amount_paid', 'currency',
        'trial_ends_at', 'current_period_start', 'current_period_end',
        'cancelled_at', 'cancel_at_period_end', 'cancellation_reason',
        'auto_renew', 'payment_method', 'payment_phone',
        'properties_used', 'boost_credits_used', 'boost_credits_remaining',
        'previous_subscription_id',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at'           => 'datetime',
            'current_period_start'    => 'datetime',
            'current_period_end'      => 'datetime',
            'cancelled_at'            => 'datetime',
            'cancel_at_period_end'    => 'datetime',
            'auto_renew'              => 'boolean',
            'amount_paid'             => 'float',
            'properties_used'         => 'integer',
            'boost_credits_used'      => 'integer',
            'boost_credits_remaining' => 'integer',
        ];
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /** Vérifie si l'abonnement est actuellement actif (accès aux features). */
    public function getIsActiveAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_TRIAL, self::STATUS_PAST_DUE])
            && $this->current_period_end->isFuture();
    }

    /** Jours restants dans la période courante. */
    public function getDaysRemainingAttribute(): int
    {
        return max(0, (int) now()->diffInDays($this->current_period_end, false));
    }

    /** Vérifie si l'utilisateur peut encore publier des annonces. */
    public function canPublishProperty(): bool
    {
        if (! $this->is_active) return false;
        if ($this->plan->isUnlimited('max_properties')) return true;
        return $this->properties_used < $this->plan->max_properties;
    }

    /** Vérifie si l'utilisateur peut uploader une photo supplémentaire. */
    public function canUploadPhoto(Property $property): bool
    {
        if (! $this->is_active) return false;
        if ($this->plan->isUnlimited('max_photos_per_property')) return true;
        return $property->media()->where('type', 'photo')->count() < $this->plan->max_photos_per_property;
    }

    /** Vérifie s'il reste des crédits boost. */
    public function hasBoostCredits(): bool
    {
        return $this->is_active && $this->boost_credits_remaining > 0;
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /** Consomme un crédit boost. */
    public function useBoostCredit(): void
    {
        if (! $this->hasBoostCredits()) {
            throw new \RuntimeException("Aucun crédit boost disponible.");
        }
        $this->increment('boost_credits_used');
        $this->decrement('boost_credits_remaining');
    }

    /** Réinitialise les crédits boost en début de période. */
    public function resetBoostCredits(): void
    {
        $this->update([
            'boost_credits_used'      => 0,
            'boost_credits_remaining' => $this->plan->boost_credits_monthly,
        ]);
    }

    /** Renouvelle l'abonnement pour la période suivante. */
    public function renew(): void
    {
        $duration = $this->billing_cycle === 'yearly' ? 365 : 30;
        $this->update([
            'status'               => self::STATUS_ACTIVE,
            'current_period_start' => now(),
            'current_period_end'   => now()->addDays($duration),
        ]);
        $this->resetBoostCredits();
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function user(): BelongsTo  { return $this->belongsTo(User::class); }
    public function plan(): BelongsTo  { return $this->belongsTo(SubscriptionPlan::class, 'plan_id'); }
    public function invoices(): HasMany { return $this->hasMany(SubscriptionInvoice::class, 'subscription_id'); }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_TRIAL, self::STATUS_PAST_DUE])
                     ->where('current_period_end', '>', now());
    }

    public function scopeExpiringSoon($query, int $days = 7)
    {
        return $query->where('status', self::STATUS_ACTIVE)
                     ->where('auto_renew', false)
                     ->whereBetween('current_period_end', [now(), now()->addDays($days)]);
    }

    public function scopeDueForRenewal($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
                     ->where('auto_renew', true)
                     ->where('current_period_end', '<=', now()->addDays(1));
    }
}


/**
 * Modèle PropertyBoost — Boost de visibilité d'un bien.
 */
class PropertyBoost extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'property_id', 'owner_id', 'subscription_id',
        'type', 'boost_score_added', 'duration_days',
        'price_paid', 'currency', 'is_paid_with_credits',
        'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at'            => 'datetime',
            'ends_at'              => 'datetime',
            'is_active'            => 'boolean',
            'is_paid_with_credits' => 'boolean',
            'price_paid'           => 'float',
            'boost_score_added'    => 'integer',
            'duration_days'        => 'integer',
        ];
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->ends_at->isPast();
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function owner(): BelongsTo    { return $this->belongsTo(User::class, 'owner_id'); }

    public function scopeCurrentlyActive($query)
    {
        return $query->where('is_active', true)->where('ends_at', '>', now());
    }
}


/**
 * Modèle MarketplacePartner — Partenaire professionnel (notaire, avocat, etc.).
 */
class MarketplacePartner extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id', 'business_name', 'slug', 'description', 'type',
        'phone', 'email', 'website', 'address', 'city', 'country_code',
        'monthly_fee', 'commission_rate', 'currency',
        'leads_count', 'reviews_count', 'average_rating',
        'is_verified', 'is_active', 'is_featured',
        'service_areas', 'certifications', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'monthly_fee'     => 'float',
            'commission_rate' => 'float',
            'average_rating'  => 'float',
            'is_verified'     => 'boolean',
            'is_active'       => 'boolean',
            'is_featured'     => 'boolean',
            'service_areas'   => 'array',
            'certifications'  => 'array',
            'metadata'        => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn($p) => $p->slug ??= Str::slug($p->business_name));
    }

    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
    public function leads(): HasMany    { return $this->hasMany(MarketplaceLead::class, 'partner_id'); }

    public function scopeVerified($query) { return $query->where('is_verified', true)->where('is_active', true); }
    public function scopeByType($query, string $type) { return $query->where('type', $type); }
    public function scopeInCity($query, string $city)
    {
        return $query->where(fn($q) =>
            $q->where('city', $city)->orWhereJsonContains('service_areas', $city)
        );
    }
}


/**
 * Modèle CommissionConfig — Règle de commission configurable.
 */
class CommissionConfig extends Model
{
    protected $fillable = [
        'name', 'listing_type', 'city', 'country_code', 'category_id', 'plan_id',
        'rate', 'min_amount', 'max_amount', 'priority', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'rate'       => 'float',
            'min_amount' => 'float',
            'max_amount' => 'float',
            'priority'   => 'integer',
            'is_active'  => 'boolean',
        ];
    }
}
