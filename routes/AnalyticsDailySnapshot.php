<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle AnalyticsDailySnapshot — Métriques globales pré-agrégées par jour.
 * Calculé via un job nightly, lu sans jointures pour les dashboards admin.
 */
class AnalyticsDailySnapshot extends Model
{
    protected $fillable = [
        'snapshot_date',
        'revenue_total', 'revenue_commissions', 'currency',
        'revenue_mtn_momo', 'revenue_orange_money', 'revenue_bank_transfer',
        'properties_submitted', 'properties_published', 'properties_reserved',
        'properties_sold', 'properties_rented',
        'new_users', 'new_owners', 'new_buyers',
        'reviews_submitted', 'reviews_approved', 'reviews_rejected',
        'reviews_sla_breached', 'avg_review_hours',
        'total_views', 'total_visits_planned', 'total_reservations', 'conversion_rate',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_date'      => 'date',
            'revenue_total'      => 'float',
            'revenue_commissions'=> 'float',
            'conversion_rate'    => 'float',
            'avg_review_hours'   => 'float',
        ];
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeLastDays($query, int $days)
    {
        return $query->where('snapshot_date', '>=', now()->subDays($days)->toDateString())
                     ->orderBy('snapshot_date');
    }

    public function scopeCurrentMonth($query)
    {
        return $query->whereYear('snapshot_date', now()->year)
                     ->whereMonth('snapshot_date', now()->month)
                     ->orderBy('snapshot_date');
    }
}


/**
 * Modèle AnalyticsPropertySnapshot — Performances journalières d'un bien.
 */
class AnalyticsPropertySnapshot extends Model
{
    protected $fillable = [
        'property_id', 'owner_id', 'snapshot_date',
        'views_count', 'unique_visitors', 'favorites_added',
        'visits_requested', 'reservations_count',
    ];

    protected function casts(): array
    {
        return ['snapshot_date' => 'date'];
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function owner(): BelongsTo    { return $this->belongsTo(User::class, 'owner_id'); }

    public function scopeForOwner($query, string $ownerId)
    {
        return $query->where('owner_id', $ownerId);
    }
}


/**
 * Modèle ActivityEvent — Fil d'activité temps réel pour le dashboard admin.
 */
class ActivityEvent extends Model
{
    const UPDATED_AT = null; // pas de updated_at

    protected $fillable = [
        'event_type', 'actor_id', 'subject_id', 'subject_type', 'payload', 'severity',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    /**
     * Enregistre un événement d'activité.
     */
    public static function record(
        string  $eventType,
        array   $payload = [],
        string  $severity = 'info',
        ?string $actorId = null,
        ?string $subjectId = null,
        ?string $subjectType = null
    ): self {
        return static::create([
            'event_type'   => $eventType,
            'actor_id'     => $actorId,
            'subject_id'   => $subjectId,
            'subject_type' => $subjectType,
            'payload'      => $payload,
            'severity'     => $severity,
        ]);
    }

    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours))->latest();
    }

    public function scopeOfSeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }
}
