<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Modèle PaymentTransaction — Transaction de paiement immobilier.
 *
 * @property string  $id
 * @property string  $reservation_id
 * @property string  $provider       mtn_momo|orange_money|bank_transfer|escrow|manual
 * @property string  $status         pending|processing|completed|failed|cancelled|refunded
 * @property string  $type           full_payment|deposit|installment|commission|refund|escrow_release
 * @property float   $amount
 * @property float   $platform_fee
 * @property float   $net_amount
 * @property string  $reference
 * @property string  $idempotency_key
 */
class PaymentTransaction extends Model
{
    use HasUuids, SoftDeletes;

    const STATUS_PENDING    = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED  = 'completed';
    const STATUS_FAILED     = 'failed';
    const STATUS_CANCELLED  = 'cancelled';
    const STATUS_REFUNDED   = 'refunded';
    const STATUS_DISPUTED   = 'disputed';

    const TYPE_FULL_PAYMENT   = 'full_payment';
    const TYPE_DEPOSIT        = 'deposit';
    const TYPE_INSTALLMENT    = 'installment';
    const TYPE_COMMISSION     = 'commission';
    const TYPE_REFUND         = 'refund';
    const TYPE_ESCROW_RELEASE = 'escrow_release';

    protected $fillable = [
        'reservation_id', 'payer_id', 'payee_id', 'processed_by',
        'amount', 'platform_fee', 'net_amount', 'currency',
        'provider', 'provider_reference', 'provider_status', 'provider_metadata',
        'status', 'type', 'idempotency_key', 'reference',
        'initiated_at', 'completed_at', 'failed_at', 'failure_reason',
        'attempt_count', 'next_retry_at',
        'receipt_path', 'receipt_generated_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount'           => 'float',
            'platform_fee'     => 'float',
            'net_amount'       => 'float',
            'provider_metadata'=> 'array',
            'metadata'         => 'array',
            'initiated_at'     => 'datetime',
            'completed_at'     => 'datetime',
            'failed_at'        => 'datetime',
            'next_retry_at'    => 'datetime',
            'receipt_generated_at' => 'datetime',
            'attempt_count'    => 'integer',
        ];
    }

    // =========================================================================
    // HOOKS
    // =========================================================================

    protected static function booted(): void
    {
        static::creating(function (self $tx) {
            $tx->idempotency_key = $tx->idempotency_key ?? (string) Str::uuid();
            $tx->reference       = $tx->reference ?? static::generateReference();
            $tx->initiated_at    = $tx->initiated_at ?? now();
        });
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * Prix formaté avec la devise.
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 0, ',', ' ') . ' ' . $this->currency;
    }

    /**
     * Vérifie si la transaction peut être relancée.
     */
    public function getCanRetryAttribute(): bool
    {
        return $this->status === self::STATUS_FAILED && $this->attempt_count < 3;
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Marque la transaction comme complétée.
     */
    public function markCompleted(string $providerReference, array $metadata = []): void
    {
        $this->update([
            'status'             => self::STATUS_COMPLETED,
            'provider_reference' => $providerReference,
            'provider_metadata'  => array_merge($this->provider_metadata ?? [], $metadata),
            'completed_at'       => now(),
        ]);
    }

    /**
     * Marque la transaction comme échouée avec la raison.
     */
    public function markFailed(string $reason, ?string $providerStatus = null): void
    {
        $this->update([
            'status'          => self::STATUS_FAILED,
            'failure_reason'  => $reason,
            'provider_status' => $providerStatus,
            'failed_at'       => now(),
            'next_retry_at'   => $this->attempt_count < 3 ? now()->addMinutes(15 * $this->attempt_count) : null,
        ]);
    }

    /**
     * Planifie une nouvelle tentative.
     */
    public function scheduleRetry(): void
    {
        $this->update([
            'status'        => self::STATUS_PENDING,
            'attempt_count' => $this->attempt_count + 1,
            'next_retry_at' => null,
        ]);
    }

    /**
     * Génère une référence unique : REF-PAY-YYYYMMDD-XXXX
     */
    private static function generateReference(): string
    {
        do {
            $ref = 'PAY-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (static::where('reference', $ref)->exists());
        return $ref;
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
    public function payer(): BelongsTo       { return $this->belongsTo(User::class, 'payer_id'); }
    public function payee(): BelongsTo       { return $this->belongsTo(User::class, 'payee_id'); }
    public function commission(): HasOne     { return $this->hasOne(PaymentCommission::class, 'transaction_id'); }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeCompleted($query) { return $query->where('status', self::STATUS_COMPLETED); }
    public function scopePendingRetry($query)
    {
        return $query->where('status', self::STATUS_FAILED)
                     ->where('attempt_count', '<', 3)
                     ->where('next_retry_at', '<=', now());
    }
}


/**
 * Modèle PaymentInstallmentPlan — Plan de paiement fractionné.
 */
class PaymentInstallmentPlan extends Model
{
    use HasUuids;

    protected $fillable = [
        'reservation_id', 'created_by', 'total_installments', 'paid_installments',
        'total_amount', 'amount_paid', 'currency', 'status', 'defaulted_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount'        => 'float',
            'amount_paid'         => 'float',
            'total_installments'  => 'integer',
            'paid_installments'   => 'integer',
            'defaulted_at'        => 'datetime',
        ];
    }

    /**
     * Progression en pourcentage.
     */
    public function getProgressPctAttribute(): int
    {
        return $this->total_amount > 0
            ? (int) round(($this->amount_paid / $this->total_amount) * 100)
            : 0;
    }

    public function installments(): HasMany
    {
        return $this->hasMany(PaymentInstallment::class, 'plan_id')->orderBy('installment_number');
    }

    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
}


/**
 * Modèle PaymentInstallment — Versement individuel d'un plan fractionné.
 */
class PaymentInstallment extends Model
{
    use HasUuids;

    protected $fillable = [
        'plan_id', 'transaction_id', 'installment_number',
        'amount', 'amount_paid', 'currency', 'due_date', 'paid_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'amount'     => 'float',
            'amount_paid'=> 'float',
            'due_date'   => 'datetime',
            'paid_at'    => 'datetime',
        ];
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'pending' && $this->due_date->isPast();
    }

    public function plan(): BelongsTo        { return $this->belongsTo(PaymentInstallmentPlan::class, 'plan_id'); }
    public function transaction(): BelongsTo { return $this->belongsTo(PaymentTransaction::class, 'transaction_id'); }
}


/**
 * Modèle EscrowAccount — Compte de séquestre pour sécuriser les transactions.
 */
class EscrowAccount extends Model
{
    use HasUuids;

    protected $fillable = [
        'reservation_id', 'buyer_id', 'seller_id',
        'amount', 'amount_released', 'currency', 'status',
        'funded_at', 'released_at', 'release_conditions_met_at',
        'release_conditions', 'released_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'          => 'float',
            'amount_released' => 'float',
            'funded_at'       => 'datetime',
            'released_at'     => 'datetime',
            'release_conditions_met_at' => 'datetime',
        ];
    }

    public function getAmountPendingAttribute(): float
    {
        return max(0, $this->amount - $this->amount_released);
    }

    public function reservation(): BelongsTo { return $this->belongsTo(Reservation::class); }
    public function buyer(): BelongsTo       { return $this->belongsTo(User::class, 'buyer_id'); }
    public function seller(): BelongsTo      { return $this->belongsTo(User::class, 'seller_id'); }
}


/**
 * Modèle PaymentCommission — Commission prélevée sur chaque transaction.
 */
class PaymentCommission extends Model
{
    use HasUuids;

    protected $fillable = [
        'transaction_id', 'property_id', 'base_amount', 'rate',
        'commission_amount', 'currency', 'type', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'base_amount'       => 'float',
            'rate'              => 'float',
            'commission_amount' => 'float',
            'paid_at'           => 'datetime',
        ];
    }

    public function transaction(): BelongsTo { return $this->belongsTo(PaymentTransaction::class, 'transaction_id'); }
    public function property(): BelongsTo    { return $this->belongsTo(Property::class); }
}


/**
 * Modèle PaymentWebhook — Événement reçu des providers de paiement.
 */
class PaymentWebhook extends Model
{
    use HasUuids;

    protected $fillable = [
        'provider', 'event_type', 'provider_event_id', 'payload',
        'signature', 'signature_valid', 'processing_status',
        'processing_error', 'transaction_id', 'retry_count',
    ];

    protected function casts(): array
    {
        return [
            'payload'          => 'array',
            'signature_valid'  => 'boolean',
            'retry_count'      => 'integer',
        ];
    }

    public function transaction(): BelongsTo { return $this->belongsTo(PaymentTransaction::class, 'transaction_id'); }
}
