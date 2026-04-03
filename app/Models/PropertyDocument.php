<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Modèle PropertyDocument — Document soumis pour un bien immobilier.
 *
 * Gère le versioning, le statut de validation, le contrôle d'accès
 * et les URLs signées S3 avec expiration.
 *
 * @property string  $id
 * @property string  $property_id
 * @property int     $document_type_id
 * @property string  $status          pending|approved|rejected|expired
 * @property int     $version
 * @property bool    $is_encrypted
 * @property bool    $has_watermark
 */
class PropertyDocument extends Model
{
    use HasUuids, SoftDeletes;

    const STATUS_PENDING  = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_EXPIRED  = 'expired';

    protected $fillable = [
        'property_id', 'document_type_id', 'uploaded_by',
        'disk', 'path', 'original_filename', 'mime_type',
        'size_bytes', 'checksum_sha256', 'is_encrypted',
        'watermarked_path', 'has_watermark',
        'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
        'version', 'previous_version_id',
        'document_date', 'expiry_date', 'metadata', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted'  => 'boolean',
            'has_watermark' => 'boolean',
            'metadata'      => 'array',
            'reviewed_at'   => 'datetime',
            'document_date' => 'date',
            'expiry_date'   => 'date',
            'size_bytes'    => 'integer',
            'version'       => 'integer',
        ];
    }

    // =========================================================================
    // HOOKS
    // =========================================================================

    protected static function booted(): void
    {
        // Suppression définitive → nettoyage S3
        static::forceDeleting(function (self $doc) {
            Storage::disk($doc->disk)->delete($doc->path);
            if ($doc->watermarked_path) {
                Storage::disk($doc->disk)->delete($doc->watermarked_path);
            }
        });
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * URL signée S3 pour lecture sécurisée (expiration 15 minutes).
     * Jamais d'URL publique permanente pour les documents sensibles.
     */
    public function getSignedUrlAttribute(): string
    {
        return Storage::disk($this->disk)
                      ->temporaryUrl($this->path, now()->addMinutes(15));
    }

    /**
     * URL signée de la version watermarkée (expiration 15 min).
     */
    public function getWatermarkedSignedUrlAttribute(): ?string
    {
        if (! $this->watermarked_path) {
            return null;
        }
        return Storage::disk($this->disk)
                      ->temporaryUrl($this->watermarked_path, now()->addMinutes(15));
    }

    /**
     * Vérifie si le document est expiré (date d'expiration dépassée).
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    /**
     * Taille lisible.
     */
    public function getReadableSizeAttribute(): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size  = $this->size_bytes;
        $unit  = 0;
        while ($size >= 1024 && $unit < 3) { $size /= 1024; $unit++; }
        return round($size, 1) . ' ' . $units[$unit];
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Approuve le document.
     */
    public function approve(User $reviewer, ?string $notes = null): void
    {
        $this->update([
            'status'      => self::STATUS_APPROVED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'notes'       => $notes,
        ]);
    }

    /**
     * Rejette le document avec une raison obligatoire.
     *
     * @throws \InvalidArgumentException
     */
    public function reject(User $reviewer, string $reason): void
    {
        if (empty(trim($reason))) {
            throw new \InvalidArgumentException('La raison du rejet est obligatoire.');
        }

        $this->update([
            'status'           => self::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'reviewed_by'      => $reviewer->id,
            'reviewed_at'      => now(),
        ]);
    }

    /**
     * Enregistre un accès dans le journal d'audit.
     */
    public function logAccess(User $user, string $action, string $purpose = ''): void
    {
        $this->accessLogs()->create([
            'accessed_by' => $user->id,
            'action'      => $action,
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
            'purpose'     => $purpose,
        ]);
    }

    /**
     * Vérifie l'intégrité du fichier (SHA-256).
     */
    public function verifyIntegrity(): bool
    {
        try {
            $content  = Storage::disk($this->disk)->get($this->path);
            $checksum = hash('sha256', $content);
            return hash_equals($this->checksum_sha256, $checksum);
        } catch (\Throwable) {
            return false;
        }
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(self::class, 'previous_version_id');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(DocumentAccessLog::class, 'document_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeLatestVersion($query)
    {
        // Seulement la dernière version de chaque type de document
        return $query->whereNotExists(function ($sub) {
            $sub->selectRaw(1)
                ->from('property_documents as pd2')
                ->whereColumn('pd2.property_id', 'property_documents.property_id')
                ->whereColumn('pd2.document_type_id', 'property_documents.document_type_id')
                ->whereColumn('pd2.version', '>', 'property_documents.version')
                ->whereNull('pd2.deleted_at');
        });
    }
}


/**
 * Modèle DocumentType — Catalogue des types de documents requis.
 */
class DocumentType extends Model
{
    protected $fillable = [
        'code', 'label', 'description', 'listing_type',
        'is_required', 'sort_order', 'allowed_mime_types',
        'max_size_bytes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_required'        => 'boolean',
            'is_active'          => 'boolean',
            'allowed_mime_types' => 'array',
            'max_size_bytes'     => 'integer',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    /**
     * Filtre les types applicables à un listing_type donné.
     */
    public function scopeForListingType($query, string $listingType)
    {
        return $query->where(function ($q) use ($listingType) {
            $q->where('listing_type', $listingType)
              ->orWhere('listing_type', 'both');
        })->where('is_active', true)->orderBy('sort_order');
    }
}


/**
 * Modèle DocumentAccessLog — Journal d'audit des accès documentaires.
 */
class DocumentAccessLog extends Model
{
    protected $fillable = [
        'document_id', 'accessed_by', 'action',
        'ip_address', 'user_agent', 'purpose',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(PropertyDocument::class, 'document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accessed_by');
    }
}


/**
 * Modèle PropertyComplianceScore — Score de complétude du dossier.
 */
class PropertyComplianceScore extends Model
{
    protected $fillable = [
        'property_id', 'score', 'required_count',
        'submitted_count', 'approved_count',
        'missing_documents', 'expired_documents',
        'is_complete', 'last_analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'missing_documents' => 'array',
            'expired_documents' => 'array',
            'is_complete'       => 'boolean',
            'last_analyzed_at'  => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
