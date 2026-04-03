<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle LegalReview — Dossier de révision juridique d'un bien.
 *
 * Cycle de vie : queued → assigned → in_review → completed
 *                                              → escalated (SLA dépassé)
 *
 * @property string        $id
 * @property string        $property_id
 * @property string|null   $assigned_to
 * @property string        $status
 * @property string|null   $decision   approved|revision_required|rejected
 * @property \Carbon\Carbon $sla_deadline
 * @property bool          $sla_breached
 * @property int           $review_round
 * @property string        $priority
 */
class LegalReview extends Model
{
    use HasUuids, SoftDeletes;

    const STATUS_QUEUED    = 'queued';
    const STATUS_ASSIGNED  = 'assigned';
    const STATUS_IN_REVIEW = 'in_review';
    const STATUS_COMPLETED = 'completed';
    const STATUS_ESCALATED = 'escalated';

    const DECISION_APPROVED   = 'approved';
    const DECISION_REVISION   = 'revision_required';
    const DECISION_REJECTED   = 'rejected';

    const SLA_HOURS        = 24;
    const SLA_ALERT_HOURS  = 20; // Alerte envoyée à T+20h

    protected $fillable = [
        'property_id', 'assigned_to', 'submitted_by',
        'status', 'decision', 'decided_at',
        'sla_deadline', 'sla_alert_sent', 'sla_breached', 'sla_breached_at', 'sla_duration_minutes',
        'review_round', 'priority', 'priority_score',
    ];

    protected function casts(): array
    {
        return [
            'sla_deadline'       => 'datetime',
            'sla_breached_at'    => 'datetime',
            'decided_at'         => 'datetime',
            'sla_alert_sent'     => 'boolean',
            'sla_breached'       => 'boolean',
            'review_round'       => 'integer',
            'priority_score'     => 'integer',
            'sla_duration_minutes'=> 'integer',
        ];
    }

    // =========================================================================
    // HOOKS
    // =========================================================================

    protected static function booted(): void
    {
        static::creating(function (self $review) {
            // SLA deadline = soumission + 24h (hors week-end si configuré)
            $review->sla_deadline = now()->addHours(self::SLA_HOURS);

            // Calcul du score de priorité initial
            $review->priority_score = $review->computePriorityScore();
        });
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * Heures restantes avant la deadline SLA.
     */
    public function getSlaRemainingHoursAttribute(): float
    {
        return max(0, now()->diffInHours($this->sla_deadline, false));
    }

    /**
     * Progression du SLA en pourcentage (0–100).
     */
    public function getSlaPctAttribute(): int
    {
        $totalSeconds   = self::SLA_HOURS * 3600;
        $elapsedSeconds = $this->created_at->diffInSeconds(now());
        return min(100, (int) round(($elapsedSeconds / $totalSeconds) * 100));
    }

    /**
     * Vérifie si l'alerte SLA doit être envoyée (T+20h non encore envoyée).
     */
    public function needsSlaAlert(): bool
    {
        return ! $this->sla_alert_sent
            && ! $this->sla_breached
            && now()->gte($this->created_at->addHours(self::SLA_ALERT_HOURS))
            && $this->status !== self::STATUS_COMPLETED;
    }

    /**
     * Vérifie si le SLA est dépassé (T+24h).
     */
    public function isSlaBreached(): bool
    {
        return ! $this->sla_breached
            && now()->gt($this->sla_deadline)
            && $this->status !== self::STATUS_COMPLETED;
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Assigne le dossier à un conseiller juridique.
     */
    public function assignTo(User $counselor): void
    {
        $this->update([
            'assigned_to' => $counselor->id,
            'status'      => self::STATUS_ASSIGNED,
        ]);
    }

    /**
     * Marque le dossier comme en cours de révision.
     */
    public function startReview(): void
    {
        $this->update(['status' => self::STATUS_IN_REVIEW]);
    }

    /**
     * Complète le dossier avec une décision.
     */
    public function complete(string $decision): void
    {
        $durationMinutes = (int) $this->created_at->diffInMinutes(now());

        $this->update([
            'status'               => self::STATUS_COMPLETED,
            'decision'             => $decision,
            'decided_at'           => now(),
            'sla_duration_minutes' => $durationMinutes,
        ]);
    }

    /**
     * Escalade le dossier vers l'admin (SLA dépassé).
     */
    public function escalate(): void
    {
        $this->update([
            'status'          => self::STATUS_ESCALATED,
            'sla_breached'    => true,
            'sla_breached_at' => now(),
        ]);
    }

    /**
     * Calcule le score de priorité.
     * Plus le score est élevé, plus le dossier remonte dans la file.
     */
    public function computePriorityScore(): int
    {
        $score = 0;

        // Prix élevé → priorité haute (propriétés premium)
        $price = $this->property?->price ?? 0;
        $score += match (true) {
            $price >= 100_000_000 => 30,
            $price >= 50_000_000  => 20,
            $price >= 20_000_000  => 10,
            default               => 0,
        };

        // Round de révision (re-soumissions → priorité plus haute)
        $score += ($this->review_round - 1) * 15;

        // Dossier complet → bonus
        $score += $this->property?->complianceScore?->score >= 100 ? 20 : 0;

        // Urgence manuelle
        $score += match ($this->priority) {
            'urgent' => 50,
            'high'   => 25,
            'low'    => -10,
            default  => 0,
        };

        return $score;
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function opinion(): HasOne
    {
        return $this->hasOne(LegalReviewOpinion::class, 'legal_review_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /** File d'attente triée par priorité. */
    public function scopeQueue($query)
    {
        return $query->whereIn('status', [self::STATUS_QUEUED, self::STATUS_ASSIGNED])
                     ->orderByDesc('priority_score')
                     ->orderBy('sla_deadline');
    }

    /** Dossiers approchant la deadline SLA. */
    public function scopeNearingSla($query)
    {
        return $query->where('status', '!=', self::STATUS_COMPLETED)
                     ->where('sla_deadline', '<=', now()->addHours(4));
    }

    /** Dossiers avec SLA dépassé. */
    public function scopeSlaBreached($query)
    {
        return $query->where('sla_deadline', '<', now())
                     ->where('status', '!=', self::STATUS_COMPLETED)
                     ->where('sla_breached', false);
    }
}


/**
 * Modèle LegalReviewOpinion — Avis structuré du conseiller juridique.
 */
class LegalReviewOpinion extends Model
{
    use HasUuids;

    protected $fillable = [
        'legal_review_id', 'authored_by',
        'verdict', 'checklist_results', 'summary',
        'public_comment', 'internal_notes',
        'required_corrections', 'rejection_grounds', 'eligible_for_appeal',
    ];

    protected function casts(): array
    {
        return [
            'checklist_results'   => 'array',
            'required_corrections'=> 'array',
            'eligible_for_appeal' => 'boolean',
        ];
    }

    public function legalReview(): BelongsTo
    {
        return $this->belongsTo(LegalReview::class, 'legal_review_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authored_by');
    }
}
