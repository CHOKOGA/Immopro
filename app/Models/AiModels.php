<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle AiPriceEstimate — Estimation de prix générée par l'IA.
 *
 * @property string  $id
 * @property string  $property_id
 * @property float   $estimated_price
 * @property float   $price_low
 * @property float   $price_high
 * @property int     $confidence_score   0-100
 * @property string  $confidence_level   low|medium|high|very_high
 * @property string  $reasoning
 * @property bool    $is_active
 */
class AiPriceEstimate extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'property_id', 'requested_by',
        'estimated_price', 'price_low', 'price_high', 'currency',
        'confidence_score', 'confidence_level',
        'comparable_properties', 'market_factors', 'reasoning', 'price_trend',
        'comparable_count', 'model_used', 'tokens_used',
        'valid_until', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'estimated_price'       => 'float',
            'price_low'             => 'float',
            'price_high'            => 'float',
            'confidence_score'      => 'integer',
            'comparable_properties' => 'array',
            'market_factors'        => 'array',
            'price_trend'           => 'array',
            'is_active'             => 'boolean',
            'valid_until'           => 'datetime',
            'tokens_used'           => 'integer',
            'comparable_count'      => 'integer',
        ];
    }

    // ── Accesseurs ────────────────────────────────────────────────────────

    /**
     * L'estimation est-elle encore valide (< 30 jours) ?
     */
    public function getIsValidAttribute(): bool
    {
        return $this->is_active && $this->valid_until->isFuture();
    }

    /**
     * Fourchette formatée lisible.
     */
    public function getFormattedRangeAttribute(): string
    {
        return number_format($this->price_low, 0, ',', ' ')
            . ' – '
            . number_format($this->price_high, 0, ',', ' ')
            . ' ' . $this->currency;
    }

    /**
     * Badge de confiance avec couleur associée.
     */
    public function getConfidenceBadgeAttribute(): array
    {
        return match ($this->confidence_level) {
            'very_high' => ['label' => 'Très haute', 'color' => 'green'],
            'high'      => ['label' => 'Haute',      'color' => 'teal'],
            'medium'    => ['label' => 'Moyenne',    'color' => 'amber'],
            default     => ['label' => 'Faible',     'color' => 'red'],
        };
    }

    // ── Relations ─────────────────────────────────────────────────────────
    public function property(): BelongsTo    { return $this->belongsTo(Property::class); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }

    // ── Scopes ────────────────────────────────────────────────────────────
    public function scopeValid($query)
    {
        return $query->where('is_active', true)->where('valid_until', '>', now());
    }
}


/**
 * Modèle AiRecommendation — Recommandation de bien personnalisée.
 *
 * @property string  $user_id
 * @property string  $property_id
 * @property float   $relevance_score   0-100
 * @property string  $recommendation_type
 * @property bool    $was_clicked
 * @property bool    $led_to_reservation
 */
class AiRecommendation extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'property_id', 'relevance_score',
        'match_reasons', 'user_profile_snapshot',
        'recommendation_type', 'was_clicked', 'led_to_reservation',
        'expires_at', 'clicked_at',
    ];

    protected function casts(): array
    {
        return [
            'relevance_score'       => 'float',
            'match_reasons'         => 'array',
            'user_profile_snapshot' => 'array',
            'was_clicked'           => 'boolean',
            'led_to_reservation'    => 'boolean',
            'expires_at'            => 'datetime',
            'clicked_at'            => 'datetime',
        ];
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at->isPast();
    }

    public function markClicked(): void
    {
        $this->update(['was_clicked' => true, 'clicked_at' => now()]);
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function user(): BelongsTo     { return $this->belongsTo(User::class); }

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeForUser($query, string $userId)
    {
        return $query->where('user_id', $userId)->active()->orderByDesc('relevance_score');
    }
}


/**
 * Modèle AiAnomaly — Anomalie détectée par l'IA.
 *
 * @property string  $anomaly_type
 * @property string  $severity    low|medium|high|critical
 * @property int     $risk_score  0-100
 * @property string  $status      open|investigating|resolved|false_positive
 */
class AiAnomaly extends Model
{
    use HasUuids;

    const STATUS_OPEN         = 'open';
    const STATUS_INVESTIGATING = 'investigating';
    const STATUS_RESOLVED     = 'resolved';
    const STATUS_FALSE_POSITIVE = 'false_positive';

    protected $fillable = [
        'property_id', 'user_id', 'document_id',
        'anomaly_type', 'severity', 'risk_score',
        'description', 'evidence', 'ai_reasoning',
        'status', 'resolved_by', 'resolution_notes', 'resolved_at',
        'model_used',
    ];

    protected function casts(): array
    {
        return [
            'risk_score'   => 'integer',
            'evidence'     => 'array',
            'ai_reasoning' => 'array',
            'resolved_at'  => 'datetime',
        ];
    }

    /**
     * Couleur de sévérité pour l'interface.
     */
    public function getSeverityColorAttribute(): string
    {
        return match ($this->severity) {
            'critical' => 'red',
            'high'     => 'orange',
            'medium'   => 'amber',
            default    => 'blue',
        };
    }

    public function resolve(User $admin, string $notes): void
    {
        $this->update([
            'status'           => self::STATUS_RESOLVED,
            'resolved_by'      => $admin->id,
            'resolution_notes' => $notes,
            'resolved_at'      => now(),
        ]);
    }

    public function markFalsePositive(User $admin, string $notes): void
    {
        $this->update([
            'status'           => self::STATUS_FALSE_POSITIVE,
            'resolved_by'      => $admin->id,
            'resolution_notes' => $notes,
            'resolved_at'      => now(),
        ]);
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function user(): BelongsTo     { return $this->belongsTo(User::class); }

    public function scopeOpen($query)    { return $query->where('status', self::STATUS_OPEN); }
    public function scopeCritical($query){ return $query->whereIn('severity', ['critical', 'high']); }
}


/**
 * Modèle AiDocumentAnalysis — Résultat d'analyse documentaire par l'IA.
 */
class AiDocumentAnalysis extends Model
{
    use HasUuids;

    protected $fillable = [
        'document_id', 'property_id',
        'is_authentic', 'authenticity_score',
        'extracted_data', 'red_flags', 'missing_fields', 'ai_summary',
        'document_type_detected', 'matches_declared_type',
        'model_used', 'tokens_used',
    ];

    protected function casts(): array
    {
        return [
            'is_authentic'          => 'boolean',
            'authenticity_score'    => 'integer',
            'extracted_data'        => 'array',
            'red_flags'             => 'array',
            'missing_fields'        => 'array',
            'matches_declared_type' => 'boolean',
            'tokens_used'           => 'integer',
        ];
    }

    public function getHasRedFlagsAttribute(): bool
    {
        return ! empty($this->red_flags);
    }

    public function document(): BelongsTo { return $this->belongsTo(PropertyDocument::class, 'document_id'); }
}
