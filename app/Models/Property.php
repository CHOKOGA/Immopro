<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Modèle Property — Bien immobilier.
 *
 * États : draft → pending_review → approved → published
 *                                → revision  → pending_review
 *         published → reserved → sold | rented | published (annulation)
 *         * → archived
 *
 * @property string   $id
 * @property string   $title
 * @property string   $slug
 * @property string   $status
 * @property string   $listing_type
 * @property float    $price
 * @property string   $currency
 * @property float    $latitude
 * @property float    $longitude
 * @property bool     $is_featured
 * @property int      $views_count
 */
class Property extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    // ── États valides ───────────────────────────────────────────────────
    const STATUS_DRAFT          = 'draft';
    const STATUS_PENDING_REVIEW = 'pending_review';
    const STATUS_REVISION       = 'revision';
    const STATUS_APPROVED       = 'approved';
    const STATUS_PUBLISHED      = 'published';
    const STATUS_RESERVED       = 'reserved';
    const STATUS_SOLD           = 'sold';
    const STATUS_RENTED         = 'rented';
    const STATUS_ARCHIVED       = 'archived';

    // ── Transitions autorisées (from → [to, ...]) ───────────────────────
    const ALLOWED_TRANSITIONS = [
        self::STATUS_DRAFT          => [self::STATUS_PENDING_REVIEW, self::STATUS_ARCHIVED],
        self::STATUS_PENDING_REVIEW => [self::STATUS_APPROVED, self::STATUS_REVISION, self::STATUS_ARCHIVED],
        self::STATUS_REVISION       => [self::STATUS_PENDING_REVIEW, self::STATUS_ARCHIVED],
        self::STATUS_APPROVED       => [self::STATUS_PUBLISHED, self::STATUS_ARCHIVED],
        self::STATUS_PUBLISHED      => [self::STATUS_RESERVED, self::STATUS_ARCHIVED],
        self::STATUS_RESERVED       => [self::STATUS_PUBLISHED, self::STATUS_SOLD, self::STATUS_RENTED, self::STATUS_ARCHIVED],
        self::STATUS_SOLD           => [self::STATUS_ARCHIVED],
        self::STATUS_RENTED         => [self::STATUS_PUBLISHED, self::STATUS_ARCHIVED], // fin de bail
    ];

    protected $fillable = [
        'owner_id', 'agency_id', 'category_id',
        'title', 'slug', 'description',
        'meta_title', 'meta_description', 'meta_keywords',
        'property_type', 'transaction_type', 'status',
        'price', 'currency', 'price_negotiable', 'price_per_sqm', 'charges_included',
        'surface_area', 'rooms', 'bedrooms', 'bathrooms',
        'floor_number', 'total_floors', 'parking_spaces', 'construction_year',
        'amenities', 'features',
        'address', 'city', 'district', 'country_code', 'latitude', 'longitude', 'geo_bounds',
        'cover_image_url',
        'is_featured', 'is_boosted', 'boosted_until', 'boost_score',
        'submitted_at', 'approved_at', 'published_at', 'reserved_until', 'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'price'            => 'float',
            'price_per_sqm'    => 'float',
            'surface_area'     => 'float',
            'latitude'         => 'float',
            'longitude'        => 'float',
            'amenities'        => 'array',
            'features'         => 'array',
            'meta_keywords'    => 'array',
            'geo_bounds'       => 'array',
            'price_negotiable' => 'boolean',
            'charges_included' => 'boolean',
            'is_featured'      => 'boolean',
            'is_boosted'       => 'boolean',
            'submitted_at'     => 'datetime',
            'approved_at'      => 'datetime',
            'published_at'     => 'datetime',
            'reserved_until'   => 'datetime',
            'sold_at'          => 'datetime',
            'boosted_until'    => 'datetime',
        ];
    }

    // =========================================================================
    // HOOKS DU MODÈLE
    // =========================================================================

    protected static function booted(): void
    {
        // Génération automatique du slug à la création
        static::creating(function (self $property) {
            if (empty($property->slug)) {
                $property->slug = static::generateUniqueSlug($property->title);
            }

            // Calcul automatique du prix au m²
            if ($property->surface_area && $property->price) {
                $property->price_per_sqm = round($property->price / $property->surface_area, 2);
            }
        });

        // Recalcul du prix/m² à chaque mise à jour
        static::updating(function (self $property) {
            if ($property->isDirty(['price', 'surface_area']) && $property->surface_area) {
                $property->price_per_sqm = round($property->price / $property->surface_area, 2);
            }
        });
    }

    // =========================================================================
    // MACHINE À ÉTATS
    // =========================================================================

    /**
     * Vérifie si une transition d'état est autorisée.
     */
    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? []);
    }

    /**
     * Effectue une transition d'état avec validation.
     *
     * @throws \InvalidArgumentException
     */
    public function transitionTo(string $newStatus, User $changedBy, ?string $comment = null): void
    {
        if (! $this->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Transition '{$this->status}' → '{$newStatus}' non autorisée."
            );
        }

        $oldStatus = $this->status;

        // Timestamps métier selon l'état cible
        $timestamps = match ($newStatus) {
            self::STATUS_PENDING_REVIEW => ['submitted_at' => now()],
            self::STATUS_APPROVED       => ['approved_at'  => now()],
            self::STATUS_PUBLISHED      => ['published_at' => now()],
            self::STATUS_RESERVED       => ['reserved_until' => now()->addHours(72)],
            self::STATUS_SOLD           => ['sold_at' => now()],
            // Libération réservation si annulation
            self::STATUS_PUBLISHED      => ['reserved_until' => null],
            default                     => [],
        };

        $this->update(array_merge(['status' => $newStatus], $timestamps));

        // Enregistrement dans l'historique
        $this->statusHistories()->create([
            'changed_by'  => $changedBy->id,
            'from_status' => $oldStatus,
            'to_status'   => $newStatus,
            'comment'     => $comment,
        ]);
    }

    /**
     * Vérifie si la réservation est expirée (72h dépassées).
     */
    public function isReservationExpired(): bool
    {
        return $this->status === self::STATUS_RESERVED
            && $this->reserved_until
            && $this->reserved_until->isPast();
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * Prix formaté avec la devise.
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 0, ',', ' ') . ' ' . $this->currency;
    }

    /**
     * Durée restante de réservation en secondes.
     */
    public function getReservationRemainingSecondsAttribute(): ?int
    {
        if ($this->status !== self::STATUS_RESERVED || ! $this->reserved_until) {
            return null;
        }
        return max(0, now()->diffInSeconds($this->reserved_until, false));
    }

    /**
     * Vérifie si le bien est visible publiquement.
     */
    public function getIsVisibleAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_RESERVED]);
    }

    // =========================================================================
    // MÉTHODES UTILITAIRES
    // =========================================================================

    /**
     * Génère un slug unique basé sur le titre.
     */
    public static function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $count = 1;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$count}";
            $count++;
        }

        return $slug;
    }

    /**
     * Incrémente le compteur de vues (sans déclencher les events Eloquent).
     */
    public function incrementViews(): void
    {
        static::withoutTimestamps(
            fn() => $this->increment('views_count')
        );
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to get only active properties
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                    ->where('status', 'published')
                    ->where('is_fraudulent', false);
    }

    /**
     * Scope to get properties by owner
     */
    public function scopeByOwner($query, $ownerId)
    {
        return $query->where('owner_id', $ownerId);
    }

    /**
     * Scope to get featured properties
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope to get properties in a city
     */
    public function scopeInCity($query, $city)
    {
        return $query->where('city', $city);
    }

    /**
     * Scope to get available properties
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_active', true);
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PropertyMedia::class)->orderBy('sort_order');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PropertyMedia::class)->where('type', 'photo')->orderBy('sort_order');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(PropertyStatusHistory::class)->latest();
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(PropertyFavorite::class);
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /** Filtre les biens publiés et visibles. */
    public function scopePublished($query)
    {
        return $query->whereIn('status', [self::STATUS_PUBLISHED, self::STATUS_RESERVED]);
    }

    /** Filtre par type de transaction. */
    public function scopeForSale($query)
    {
        return $query->where('listing_type', 'sale');
    }

    public function scopeForRent($query)
    {
        return $query->where('listing_type', 'rent');
    }

    /** Filtre géographique (bounding box). */
    public function scopeWithinBounds($query, float $swLat, float $swLng, float $neLat, float $neLng)
    {
        return $query->whereBetween('latitude', [$swLat, $neLat])
                     ->whereBetween('longitude', [$swLng, $neLng]);
    }

    /** Filtre par fourchette de prix. */
    public function scopePriceBetween($query, ?float $min = null, ?float $max = null)
    {
        if ($min) $query->where('price', '>=', $min);
        if ($max) $query->where('price', '<=', $max);
        return $query;
    }

    /** Tri par pertinence (boost + date). */
    public function scopeByRelevance($query)
    {
        return $query->orderByDesc('is_featured')
                     ->orderByDesc('boost_score')
                     ->orderByDesc('published_at');
    }
}
