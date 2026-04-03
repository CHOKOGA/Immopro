<?php

namespace App\Services\Property;

use App\Models\Property;
use App\Models\PropertyMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Service de gestion des médias.
 * Upload S3, génération de miniatures et watermark dynamique.
 */
class MediaService
{
    /**
     * Upload un fichier media pour un bien.
     * Génère automatiquement une miniature et applique le watermark pour les photos.
     */
    public function upload(Property $property, UploadedFile $file, array $options = []): PropertyMedia
    {
        $type         = $this->detectType($file);
        $basePath     = "properties/{$property->id}/media";
        $filename     = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path         = "{$basePath}/{$filename}";

        // Upload du fichier original sur S3 avec chiffrement
        Storage::disk('s3')->put($path, file_get_contents($file), [
            'ServerSideEncryption' => 'AES256',
            'visibility'           => 'private',
        ]);

        $url           = Storage::disk('s3')->url($path);
        $thumbnailUrl  = null;
        $watermarkedUrl= null;
        $width = $height = null;

        // Traitement des images
        if ($type === 'photo') {
            [$thumbnailUrl, $width, $height] = $this->generateThumbnail($file, $basePath, $filename);
            $watermarkedUrl = $this->applyWatermark($file, $basePath, $filename, $property);
        }

        // Extraction des données EXIF pour les photos
        $exifData = null;
        if ($type === 'photo' && function_exists('exif_read_data')) {
            try {
                $exifData = @exif_read_data($file->getRealPath()) ?: null;
                // Filtrer les données sensibles (GPS)
                unset($exifData['GPS'], $exifData['GPSLatitude'], $exifData['GPSLongitude']);
            } catch (\Throwable $e) {
                Log::warning("Lecture EXIF échouée pour {$filename}: " . $e->getMessage());
            }
        }

        $media = PropertyMedia::create([
            'property_id'       => $property->id,
            'type'              => $type,
            'disk'              => 's3',
            'path'              => $path,
            'url'               => $url,
            'thumbnail_url'     => $thumbnailUrl,
            'watermarked_url'   => $watermarkedUrl,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type'         => $file->getMimeType(),
            'size_bytes'        => $file->getSize(),
            'width'             => $width,
            'height'            => $height,
            'alt_text'          => $options['alt_text'] ?? null,
            'sort_order'        => $options['sort_order'] ?? $property->media()->count(),
            'is_cover'          => $options['is_cover'] ?? ($property->media()->count() === 0),
            'is_watermarked'    => $watermarkedUrl !== null,
            'exif_data'         => $exifData,
        ]);

        // Mise à jour du compteur et de l'image de couverture
        $property->increment('media_count');
        if ($media->is_cover) {
            $property->update(['cover_image_url' => $watermarkedUrl ?? $url]);
        }

        return $media;
    }

    /**
     * Réordonne les médias d'un bien.
     */
    public function reorder(Property $property, array $orderedIds): void
    {
        foreach ($orderedIds as $index => $mediaId) {
            PropertyMedia::where('id', $mediaId)
                         ->where('property_id', $property->id)
                         ->update(['sort_order' => $index]);
        }
    }

    /**
     * Définit un média comme image de couverture.
     */
    public function setCover(Property $property, PropertyMedia $media): void
    {
        // Retirer l'ancien cover
        $property->media()->update(['is_cover' => false]);

        $media->update(['is_cover' => true]);
        $property->update(['cover_image_url' => $media->watermarked_url ?? $media->url]);
    }

    // ── Méthodes privées ─────────────────────────────────────────────────────

    private function detectType(UploadedFile $file): string
    {
        $mime = $file->getMimeType();
        return match (true) {
            str_starts_with($mime, 'image/')  => 'photo',
            str_starts_with($mime, 'video/')  => 'video',
            $mime === 'application/pdf'        => 'floor_plan',
            default                            => 'document',
        };
    }

    /**
     * Génère une miniature 400×300 et retourne [url, largeur, hauteur].
     */
    private function generateThumbnail(UploadedFile $file, string $basePath, string $filename): array
    {
        $thumbFilename = 'thumb_' . $filename;
        $thumbPath     = "{$basePath}/thumbnails/{$thumbFilename}";

        $image = Image::read($file->getRealPath())
                      ->cover(400, 300)
                      ->toJpeg(quality: 80);

        Storage::disk('s3')->put($thumbPath, (string) $image, [
            'ServerSideEncryption' => 'AES256',
            'visibility'           => 'public', // miniatures publiques
        ]);

        return [
            Storage::disk('s3')->url($thumbPath),
            400,
            300,
        ];
    }

    /**
     * Applique un watermark dynamique avec le nom de la plateforme.
     * Retourne l'URL de l'image watermarkée.
     */
    private function applyWatermark(UploadedFile $file, string $basePath, string $filename, Property $property): string
    {
        $wmFilename = 'wm_' . $filename;
        $wmPath     = "{$basePath}/watermarked/{$wmFilename}";

        $image = Image::read($file->getRealPath())
                      ->scaleDown(width: 1200); // max 1200px de large

        // Watermark texte en bas à droite
        $text = config('app.name') . ' — ' . $property->city;
        $image->text($text, $image->width() - 20, $image->height() - 20, function ($font) {
            $font->size(14);
            $font->color([255, 255, 255, 128]); // blanc semi-transparent
            $font->align('right');
            $font->valign('bottom');
        });

        Storage::disk('s3')->put($wmPath, (string) $image->toJpeg(quality: 85), [
            'ServerSideEncryption' => 'AES256',
            'visibility'           => 'public',
        ]);

        return Storage::disk('s3')->url($wmPath);
    }
}


/**
 * Service de géolocalisation.
 * Utilise l'API Google Geocoding pour convertir les adresses en coordonnées.
 */
class GeoService
{
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.google_maps.key');
    }

    /**
     * Convertit une adresse texte en coordonnées GPS.
     * Retourne ['latitude' => float, 'longitude' => float] ou null.
     */
    public function geocode(string $address): ?array
    {
        try {
            $response = Http::timeout(5)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'address' => $address,
                'key'     => $this->apiKey,
                'region'  => 'cm', // Privilégier les résultats africains
            ]);

            $data = $response->json();

            if ($data['status'] !== 'OK' || empty($data['results'])) {
                return null;
            }

            $location = $data['results'][0]['geometry']['location'];
            $bounds   = $data['results'][0]['geometry']['viewport'] ?? null;

            return [
                'latitude'   => $location['lat'],
                'longitude'  => $location['lng'],
                'geo_bounds' => $bounds,
            ];
        } catch (\Throwable $e) {
            Log::warning("Géocodage échoué pour '{$address}': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Calcule la distance en km entre deux points GPS (formule Haversine).
     */
    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}


/**
 * Service de génération SEO automatique.
 * Génère slug, meta title, meta description et mots-clés.
 */
class SeoService
{
    /**
     * Génère les métadonnées SEO pour un bien.
     */
    public function generate(array $data): array
    {
        $type      = match ($data['listing_type'] ?? 'sale') {
            'sale' => 'à vendre',
            'rent' => 'à louer',
            default => '',
        };

        $surface   = isset($data['surface_area']) ? " {$data['surface_area']}m²" : '';
        $city      = $data['city'] ?? '';
        $district  = isset($data['district']) ? ", {$data['district']}" : '';
        $price     = isset($data['price'])
            ? ' — ' . number_format($data['price'], 0, ',', ' ') . ' ' . ($data['currency'] ?? 'XAF')
            : '';

        // Meta title optimisé (60-70 chars)
        $metaTitle = "{$data['title']}{$surface} {$type} à {$city}{$price}";
        if (strlen($metaTitle) > 70) {
            $metaTitle = Str::limit($metaTitle, 67);
        }

        // Meta description (150-160 chars)
        $desc    = isset($data['description']) ? Str::limit(strip_tags($data['description']), 120) : '';
        $metaDesc = "{$data['title']}{$surface} {$type} à {$city}{$district}. {$desc}";
        if (strlen($metaDesc) > 160) {
            $metaDesc = Str::limit($metaDesc, 157);
        }

        // Mots-clés
        $keywords = array_filter([
            $data['title'] ?? null,
            $city,
            $data['district'] ?? null,
            'immobilier ' . $type,
            isset($data['listing_type']) ? ($data['listing_type'] === 'sale' ? 'achat immobilier' : 'location appartement') : null,
            $data['country_code'] ?? null,
        ]);

        return [
            'meta_title'       => $metaTitle,
            'meta_description' => $metaDesc,
            'meta_keywords'    => array_values(array_unique($keywords)),
        ];
    }
}
