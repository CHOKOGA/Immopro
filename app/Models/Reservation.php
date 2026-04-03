<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Modèle Reservation — Réservation d'un bien avec blocage 72h.
 *
 * États : active → completed (paiement OK)
 *                → expired   (72h sans paiement)
 *                → cancelled (annulation manuelle)
 *
 * @property string         $id
 * @property string         $property_id
 * @property string         $buyer_id
 * @property string         $status
 * @property string         $reference
 * @property float          $property_price
 * @property float          $deposit_amount
 * @property \Carbon\Carbon  $expires_at
 */
class Reservation extends Model
{
    use HasUuids, SoftDeletes;

    const STATUS_ACTIVE    = 'active';
    const STATUS_EXPIRED   = 'expired';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_COMPLETED = 'completed';

    const DURATION_HOURS = 72;

    protected $fillable = [
        'property_id', 'buyer_id', 'cancelled_by',
        'status', 'reserved_at', 'expires_at',
        'completed_at', 'cancelled_at', 'cancellation_reason',
        'property_price', 'deposit_amount', 'currency',
        'buyer_conditions', 'owner_conditions', 'conditions_agreed',
        'reference', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'reserved_at'        => 'datetime',
            'expires_at'         => 'datetime',
            'completed_at'       => 'datetime',
            'cancelled_at'       => 'datetime',
            'conditions_agreed'  => 'boolean',
            'property_price'     => 'float',
            'deposit_amount'     => 'float',
            'metadata'           => 'array',
        ];
    }

    // =========================================================================
    // HOOKS
    // =========================================================================

    protected static function booted(): void
    {
        static::creating(function (self $reservation) {
            $reservation->reserved_at = $reservation->reserved_at ?? now();
            $reservation->expires_at  = now()->addHours(self::DURATION_HOURS);
            $reservation->reference   = static::generateReference();
        });
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * Secondes restantes avant expiration (0 si expirée).
     */
    public function getRemainingSecondsAttribute(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    /**
     * Progression expiration en pourcentage (0=début, 100=expirée).
     */
    public function getExpirationPctAttribute(): int
    {
        $total   = self::DURATION_HOURS * 3600;
        $elapsed = $this->reserved_at->diffInSeconds(now());
        return min(100, (int) round(($elapsed / $total) * 100));
    }

    /**
     * Vérifie si la réservation est expirée.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->expires_at->isPast();
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Marque la réservation comme expirée.
     */
    public function expire(): void
    {
        $this->update(['status' => self::STATUS_EXPIRED]);
    }

    /**
     * Annule la réservation avec un motif.
     */
    public function cancel(User $cancelledBy, string $reason = ''): void
    {
        $this->update([
            'status'              => self::STATUS_CANCELLED,
            'cancelled_by'        => $cancelledBy->id,
            'cancelled_at'        => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    /**
     * Finalise la réservation après paiement.
     */
    public function complete(): void
    {
        $this->update([
            'status'       => self::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
    }

    /**
     * Génère une référence unique (ex: RES-20250115-A3F7).
     */
    private static function generateReference(): string
    {
        do {
            $ref = 'RES-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(PropertyVisit::class, 'reservation_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)->where('expires_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)->where('expires_at', '<=', now());
    }
}


/**
 * Modèle PropertyVisit — Visite planifiée d'un bien.
 *
 * @property string         $id
 * @property string         $property_id
 * @property string         $visitor_id
 * @property string         $status
 * @property \Carbon\Carbon  $scheduled_at
 * @property int            $duration_minutes
 */
class PropertyVisit extends Model
{
    use HasUuids, SoftDeletes;

    const STATUS_PENDING     = 'pending';
    const STATUS_CONFIRMED   = 'confirmed';
    const STATUS_RESCHEDULED = 'rescheduled';
    const STATUS_CANCELLED   = 'cancelled';
    const STATUS_COMPLETED   = 'completed';
    const STATUS_NO_SHOW     = 'no_show';

    protected $fillable = [
        'property_id', 'visitor_id', 'reservation_id', 'confirmed_by',
        'status', 'scheduled_at', 'confirmed_at_time', 'duration_minutes',
        'meeting_point', 'access_instructions',
        'visitor_rating', 'visitor_feedback', 'feedback_given_at',
        'google_event_id_visitor', 'google_event_id_owner', 'calendar_synced',
        'reminder_24h_sent', 'reminder_1h_sent', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at'        => 'datetime',
            'confirmed_at_time'   => 'datetime',
            'feedback_given_at'   => 'datetime',
            'calendar_synced'     => 'boolean',
            'reminder_24h_sent'   => 'boolean',
            'reminder_1h_sent'    => 'boolean',
            'visitor_rating'      => 'integer',
            'duration_minutes'    => 'integer',
        ];
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * Heure de fin de visite calculée.
     */
    public function getEndsAtAttribute(): \Carbon\Carbon
    {
        return $this->scheduled_at->addMinutes($this->duration_minutes);
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Confirme la visite par le propriétaire.
     */
    public function confirm(User $owner, ?string $accessInstructions = null): void
    {
        $this->update([
            'status'               => self::STATUS_CONFIRMED,
            'confirmed_by'         => $owner->id,
            'confirmed_at_time'    => $this->scheduled_at,
            'access_instructions'  => $accessInstructions,
        ]);
    }

    /**
     * Reporte la visite avec un nouveau créneau.
     */
    public function reschedule(\Carbon\Carbon $newTime): void
    {
        $this->update([
            'status'       => self::STATUS_RESCHEDULED,
            'scheduled_at' => $newTime,
        ]);
    }

    /**
     * Enregistre le feedback post-visite.
     *
     * @throws \InvalidArgumentException
     */
    public function submitFeedback(int $rating, string $feedback): void
    {
        if ($rating < 1 || $rating > 5) {
            throw new \InvalidArgumentException('La note doit être entre 1 et 5.');
        }

        $this->update([
            'visitor_rating'   => $rating,
            'visitor_feedback' => $feedback,
            'feedback_given_at'=> now(),
            'status'           => self::STATUS_COMPLETED,
        ]);
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visitor_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeUpcoming($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED])
                     ->where('scheduled_at', '>', now());
    }

    public function scopeNeedsReminder24h($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED)
                     ->where('reminder_24h_sent', false)
                     ->whereBetween('scheduled_at', [now()->addHours(23), now()->addHours(25)]);
    }

    public function scopeNeedsReminder1h($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED)
                     ->where('reminder_1h_sent', false)
                     ->whereBetween('scheduled_at', [now()->addMinutes(50), now()->addMinutes(70)]);
    }
}


/**
 * Modèle OwnerAvailability — Disponibilités du propriétaire pour les visites.
 */
class OwnerAvailability extends Model
{
    use HasUuids;

    protected $fillable = [
        'owner_id', 'property_id', 'day_of_week',
        'start_time', 'end_time', 'is_recurring',
        'specific_date', 'is_blocked',
        'timezone', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_recurring' => 'boolean',
            'is_blocked'   => 'boolean',
            'is_active'    => 'boolean',
            'specific_date'=> 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
