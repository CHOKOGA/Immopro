<?php

namespace App\Services\Property;

use App\Events\Property\PropertyPublished;
use App\Events\Property\PropertyStatusChanged;
use App\Events\Property\PropertySubmittedForReview;
use App\Models\Property;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service principal de gestion des biens immobiliers.
 * Orchestre le CRUD, le workflow d'états, la recherche et les statistiques.
 */
class PropertyService
{
    public function __construct(
        private readonly MediaService    $mediaService,
        private readonly GeoService      $geoService,
        private readonly SeoService      $seoService,
    ) {}

    // =========================================================================
    // CRUD
    // =========================================================================

    /**
     * Crée un bien en brouillon.
     *
     * @throws ValidationException
     */
    public function create(array $data, User $owner): Property
    {
        return DB::transaction(function () use ($data, $owner) {
            // Géocodage automatique si les coordonnées ne sont pas fournies
            if (! isset($data['latitude']) && isset($data['address'], $data['city'])) {
                $coords = $this->geoService->geocode("{$data['address']}, {$data['city']}, {$data['country_code']}");
                $data   = array_merge($data, $coords ?? []);
            }

            // Génération des métadonnées SEO
            $seoData = $this->seoService->generate($data);
            $data    = array_merge($data, $seoData);

            $property = Property::create(array_merge($data, [
                'owner_id' => $owner->id,
                'status'   => Property::STATUS_DRAFT,
            ]));

            return $property;
        });
    }

    /**
     * Met à jour un bien (autorisé uniquement en brouillon ou révision).
     *
     * @throws ValidationException
     */
    public function update(Property $property, array $data, User $editor): Property
    {
        $editableStatuses = [Property::STATUS_DRAFT, Property::STATUS_REVISION];

        if (! in_array($property->status, $editableStatuses)) {
            throw ValidationException::withMessages([
                'status' => "Un bien '{$property->status}' ne peut pas être modifié.",
            ]);
        }

        return DB::transaction(function () use ($property, $data, $editor) {
            // Regéocodage si l'adresse change
            if (isset($data['address']) && $data['address'] !== $property->address) {
                $city   = $data['city'] ?? $property->city;
                $coords = $this->geoService->geocode("{$data['address']}, {$city}");
                $data   = array_merge($data, $coords ?? []);
            }

            // Régénération SEO si le titre change
            if (isset($data['title']) && $data['title'] !== $property->title) {
                $seoData = $this->seoService->generate(array_merge($property->toArray(), $data));
                $data    = array_merge($data, $seoData);
                // Nouveau slug unique
                $data['slug'] = Property::generateUniqueSlug($data['title']);
            }

            $property->update($data);
            return $property->fresh();
        });
    }

    /**
     * Archive (suppression logique) un bien.
     *
     * @throws ValidationException
     */
    public function archive(Property $property, User $user, string $reason = ''): void
    {
        $nonArchivable = [Property::STATUS_SOLD, Property::STATUS_RENTED];

        if (in_array($property->status, $nonArchivable)) {
            throw ValidationException::withMessages([
                'status' => 'Un bien vendu ou loué ne peut pas être archivé.',
            ]);
        }

        $property->transitionTo(Property::STATUS_ARCHIVED, $user, $reason);
        $property->delete(); // soft delete
    }

    // =========================================================================
    // WORKFLOW D'ÉTATS
    // =========================================================================

    /**
     * Soumet un bien à la validation juridique.
     *
     * @throws ValidationException
     */
    public function submitForReview(Property $property, User $owner): void
    {
        $this->assertOwnership($property, $owner);
        $this->assertHasRequiredDocuments($property);

        $property->transitionTo(Property::STATUS_PENDING_REVIEW, $owner);

        event(new PropertySubmittedForReview($property));
    }

    /**
     * Approuve un bien (rôle : conseiller juridique ou admin).
     */
    public function approve(Property $property, User $reviewer, ?string $comment = null): void
    {
        $property->transitionTo(Property::STATUS_APPROVED, $reviewer, $comment);

        // Publication automatique après approbation
        $property->transitionTo(Property::STATUS_PUBLISHED, $reviewer, 'Publication automatique après validation');

        event(new PropertyPublished($property));
        event(new PropertyStatusChanged($property, Property::STATUS_APPROVED, $reviewer));
    }

    /**
     * Rejette un bien avec demande de corrections.
     *
     * @throws ValidationException
     */
    public function requestRevision(Property $property, User $reviewer, string $comment): void
    {
        if (empty($comment)) {
            throw ValidationException::withMessages([
                'comment' => 'Un commentaire est obligatoire pour demander une révision.',
            ]);
        }

        $property->transitionTo(Property::STATUS_REVISION, $reviewer, $comment);

        event(new PropertyStatusChanged($property, Property::STATUS_REVISION, $reviewer));
    }

    /**
     * Libère une réservation expirée et remet le bien en statut publié.
     */
    public function releaseExpiredReservation(Property $property): void
    {
        if (! $property->isReservationExpired()) {
            return;
        }

        // Utilisateur système pour l'historique
        $systemUser = User::where('email', config('app.system_user_email'))->firstOrFail();

        $property->transitionTo(
            Property::STATUS_PUBLISHED,
            $systemUser,
            'Réservation expirée — bien remis en vente automatiquement.'
        );

        event(new PropertyStatusChanged($property, Property::STATUS_PUBLISHED, $systemUser));
    }

    // =========================================================================
    // RECHERCHE & FILTRES
    // =========================================================================

    /**
     * Recherche paginée avec filtres multiples.
     */
    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Property::published()
            ->with(['category', 'owner:id,first_name,last_name', 'media' => fn($q) => $q->where('is_cover', true)])
            ->byRelevance();

        // Filtres de base
        if (! empty($filters['listing_type'])) {
            $query->where('listing_type', $filters['listing_type']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', 'ilike', "%{$filters['city']}%");
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // Fourchette de prix
        $query->priceBetween($filters['price_min'] ?? null, $filters['price_max'] ?? null);

        // Surface minimale
        if (! empty($filters['surface_min'])) {
            $query->where('surface_area', '>=', $filters['surface_min']);
        }

        // Chambres minimum
        if (! empty($filters['bedrooms_min'])) {
            $query->where('bedrooms', '>=', $filters['bedrooms_min']);
        }

        // Recherche géographique (bounding box)
        if (! empty($filters['bounds'])) {
            $b = $filters['bounds'];
            $query->withinBounds($b['sw_lat'], $b['sw_lng'], $b['ne_lat'], $b['ne_lng']);
        }

        // Recherche fulltext sur titre + description + adresse
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($q) use ($term) {
                $q->where('title', 'ilike', "%{$term}%")
                  ->orWhere('description', 'ilike', "%{$term}%")
                  ->orWhere('address', 'ilike', "%{$term}%")
                  ->orWhere('district', 'ilike', "%{$term}%");
            });
        }

        // Équipements requis (tous doivent être présents)
        if (! empty($filters['amenities'])) {
            foreach ($filters['amenities'] as $amenity) {
                $query->whereJsonContains('amenities', $amenity);
            }
        }

        return $query->paginate($perPage);
    }

    // =========================================================================
    // STATISTIQUES PROPRIÉTAIRE
    // =========================================================================

    /**
     * Statistiques agrégées du portefeuille d'un propriétaire.
     */
    public function ownerStats(User $owner): array
    {
        $base = Property::where('owner_id', $owner->id);

        return [
            'total'             => $base->count(),
            'by_status'         => $base->groupBy('status')
                                        ->selectRaw('status, count(*) as count')
                                        ->pluck('count', 'status'),
            'total_views'       => $base->sum('views_count'),
            'total_favorites'   => $base->sum('favorites_count'),
            'published_count'   => $base->where('status', Property::STATUS_PUBLISHED)->count(),
            'pending_count'     => $base->where('status', Property::STATUS_PENDING_REVIEW)->count(),
            'reserved_count'    => $base->where('status', Property::STATUS_RESERVED)->count(),
        ];
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Vérifie que l'utilisateur est propriétaire du bien.
     *
     * @throws ValidationException
     */
    private function assertOwnership(Property $property, User $user): void
    {
        if ($property->owner_id !== $user->id && ! $user->hasRole('admin')) {
            throw ValidationException::withMessages([
                'property' => 'Vous n\'êtes pas autorisé à modifier ce bien.',
            ]);
        }
    }

    /**
     * Vérifie que les documents requis sont présents avant soumission.
     *
     * @throws ValidationException
     */
    private function assertHasRequiredDocuments(Property $property): void
    {
        // Au minimum une photo et une description
        if ($property->media()->where('type', 'photo')->count() < 1) {
            throw ValidationException::withMessages([
                'media' => 'Au moins une photo est requise avant la soumission.',
            ]);
        }

        if (strlen($property->description) < 100) {
            throw ValidationException::withMessages([
                'description' => 'La description doit contenir au moins 100 caractères.',
            ]);
        }
    }
}
