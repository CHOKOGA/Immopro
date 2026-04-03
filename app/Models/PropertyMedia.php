<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Modèle PropertyMedia — Médias d'un bien (photos, vidéos, plans).
 * Gère l'accès aux fichiers S3, miniatures et watermarks.
 */
class PropertyMedia extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'property_id', 'type', 'disk', 'path', 'url',
        'thumbnail_url', 'watermarked_url', 'original_filename',
        'mime_type', 'size_bytes', 'width', 'height',
        'duration_seconds', 'alt_text', 'sort_order',
        'is_cover', 'is_watermarked', 'exif_data',
    ];

    protected function casts(): array
    {
        return [
            'is_cover'        => 'boolean',
            'is_watermarked'  => 'boolean',
            'exif_data'       => 'array',
            'size_bytes'      => 'integer',
            'width'           => 'integer',
            'height'          => 'integer',
            'sort_order'      => 'integer',
            'duration_seconds'=> 'integer',
        ];
    }

    // =========================================================================
    // ACCESSEURS
    // =========================================================================

    /**
     * URL de la miniature (thumbnail) ou de l'image originale si non générée.
     */
    public function getThumbnailAttribute(): string
    {
        return $this->thumbnail_url ?? $this->url;
    }

    /**
     * URL publique signée depuis S3 (valide 1 heure).
     * Utilisée pour les documents sensibles.
     */
    public function getSignedUrlAttribute(): string
    {
        return Storage::disk($this->disk)->temporaryUrl($this->path, now()->addHour());
    }

    /**
     * Taille lisible par l'humain.
     */
    public function getReadableSizeAttribute(): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size  = $this->size_bytes;
        $unit  = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 1) . ' ' . $units[$unit];
    }

    // =========================================================================
    // RELATIONS
    // =========================================================================

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    // =========================================================================
    // HOOKS
    // =========================================================================

    protected static function booted(): void
    {
        // Suppression du fichier S3 lors de la suppression définitive
        static::forceDeleting(function (self $media) {
            Storage::disk($media->disk)->delete($media->path);

            if ($media->thumbnail_url) {
                $thumbPath = str_replace(
                    Storage::disk($media->disk)->url(''),
                    '',
                    $media->thumbnail_url
                );
                Storage::disk($media->disk)->delete($thumbPath);
            }
        });
    }
}
