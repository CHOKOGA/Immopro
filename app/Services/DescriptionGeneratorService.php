<?php

namespace App\Services\Ai;

use App\Models\AiGeneratedDescription;
use App\Models\AiUserInteraction;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Service de génération de descriptions IA.
 * Utilise ClaudeService pour créer des descriptions marketing
 * professionnelles en FR/EN selon le ton choisi.
 */
class DescriptionGeneratorService
{
    // Poids des tons par type de bien (heuristique)
    private const TONE_BY_PRICE = [
        100_000_000 => 'luxury',    // > 100M XAF
        30_000_000  => 'professional',
        0           => 'friendly',
    ];

    public function __construct(
        private readonly ClaudeService $claude,
    ) {}

    /**
     * Génère et persiste une description IA pour un bien.
     * Met en cache pour éviter les appels répétés (30 jours).
     *
     * @throws \RuntimeException si l'API Claude échoue
     */
    public function generate(
        Property $property,
        string   $tone   = 'auto',
        string   $locale = 'fr'
    ): AiGeneratedDescription {
        // Résolution automatique du ton selon le prix
        if ($tone === 'auto') {
            $tone = $this->inferTone($property->price);
        }

        // Description existante et récente (<30 jours) → retourner sans rappel
        $existing = AiGeneratedDescription::where('property_id', $property->id)->first();
        if ($existing && $existing->updated_at->diffInDays(now()) < 30) {
            return $existing;
        }

        // Préparer les données pour Claude
        $data = [
            'title'        => $property->title,
            'listing_type' => $property->listing_type === 'sale' ? 'vente' : 'location',
            'category'     => $property->category->name ?? 'Bien immobilier',
            'address'      => $property->address,
            'city'         => $property->city,
            'surface_area' => $property->surface_area ?? 'Non précisée',
            'rooms'        => $property->rooms ?? 'Non précisé',
            'bedrooms'     => $property->bedrooms ?? 0,
            'bathrooms'    => $property->bathrooms ?? 0,
            'floor_number' => $property->floor_number !== null ? $property->floor_number : 'Non précisé',
            'total_floors' => $property->total_floors ?? '',
            'amenities'    => $property->amenities ?? [],
            'features'     => implode(', ', $property->features ?? []),
        ];

        // Appel Claude pour la description en FR
        $descFr = $this->claude->generateDescription($data, $tone, 'fr');

        // Description EN optionnelle (uniquement si le bien a > 10 photos = bien premium)
        $descEn = null;
        if ($property->media_count >= 10) {
            try {
                $descEn = $this->claude->generateDescription($data, $tone, 'en');
            } catch (\RuntimeException) {
                // Non-bloquant : la description EN est optionnelle
            }
        }

        return AiGeneratedDescription::updateOrCreate(
            ['property_id' => $property->id],
            [
                'description_fr' => $descFr,
                'description_en' => $descEn,
                'tone'           => $tone,
                'model_used'     => 'claude-sonnet-4-6',
                'is_approved'    => false, // nécessite approbation du propriétaire
            ]
        );
    }

    /**
     * Génère des suggestions d'amélioration pour une annonce peu performante.
     */
    public function suggestImprovements(Property $property): string
    {
        $analytics = [
            'views_30d'         => \App\Models\PropertyView::where('property_id', $property->id)
                                    ->where('viewed_at', '>=', now()->subDays(30))->count(),
            'conversion_rate'   => $property->analytics?->conversion_rate ?? 0,
            'favorites_count'   => $property->favorites_count,
            'photos_count'      => $property->media_count,
            'description_length'=> mb_strlen($property->description),
        ];

        return $this->claude->suggestImprovements($property->toArray(), $analytics);
    }

    /**
     * Détermine le ton approprié selon le prix du bien.
     */
    private function inferTone(float $price): string
    {
        foreach (self::TONE_BY_PRICE as $threshold => $tone) {
            if ($price >= $threshold) return $tone;
        }
        return 'friendly';
    }
}


/**
 * Service de tracking des interactions comportementales.
 * Enregistre les signaux utilisateur qui alimentent le moteur de recommandation.
 */
class UserBehaviorService
{
    // Poids de chaque type d'interaction pour le score de recommandation
    private const INTERACTION_WEIGHTS = [
        'view'          => 0.5,
        'long_view'     => 2.0,
        'favorite'      => 3.0,
        'unfavorite'    => -1.5,
        'contact'       => 4.0,
        'visit_request' => 5.0,
        'reservation'   => 8.0,
        'share'         => 1.5,
        'price_check'   => 1.0,
    ];

    /**
     * Enregistre une interaction utilisateur-bien.
     * Idempotent : les vues dupliquées dans la même heure sont ignorées.
     */
    public function track(
        User     $user,
        Property $property,
        string   $type,
        array    $metadata = []
    ): void {
        // Déduplication des vues simples (max 1/heure par bien)
        if ($type === 'view') {
            $exists = AiUserInteraction::where('user_id', $user->id)
                ->where('property_id', $property->id)
                ->where('type', 'view')
                ->where('occurred_at', '>=', now()->subHour())
                ->exists();

            if ($exists) return;
        }

        AiUserInteraction::create([
            'user_id'          => $user->id,
            'property_id'      => $property->id,
            'type'             => $type,
            'weight'           => self::INTERACTION_WEIGHTS[$type] ?? 1.0,
            'duration_seconds' => $metadata['duration_seconds'] ?? null,
            'occurred_at'      => now(),
        ]);

        // Si l'interaction est suffisamment forte, invalider le cache reco
        if ((self::INTERACTION_WEIGHTS[$type] ?? 0) >= 2.0) {
            \Illuminate\Support\Facades\Cache::forget("recommendations_{$user->id}");
        }
    }

    /**
     * Calcule le profil de préférences d'un utilisateur
     * à partir de son historique d'interactions (30 derniers jours).
     */
    public function buildUserProfile(User $user): array
    {
        $interactions = AiUserInteraction::where('user_id', $user->id)
            ->where('occurred_at', '>=', now()->subDays(30))
            ->with('property:id,city,listing_type,price,category_id')
            ->get();

        if ($interactions->isEmpty()) {
            return ['has_history' => false];
        }

        // Villes préférées (pondérées par le poids de l'interaction)
        $cities = $interactions->groupBy('property.city')
            ->map(fn($group) => $group->sum('weight'))
            ->sortDesc()
            ->take(3)
            ->keys()
            ->toArray();

        // Types de transaction préférés
        $types = $interactions->groupBy('property.listing_type')
            ->map(fn($g) => $g->sum('weight'))
            ->sortDesc();

        // Fourchette de prix (centile 10–90 des biens consultés)
        $prices = $interactions->pluck('property.price')->filter()->sort()->values();
        $priceRange = $prices->count() >= 3 ? [
            'min' => $prices->percentile(10),
            'max' => $prices->percentile(90),
        ] : null;

        // IDs des biens déjà vus (pour les exclure des recommandations)
        $seenIds = $interactions->pluck('property_id')->unique()->toArray();

        return [
            'has_history'      => true,
            'preferred_cities' => $cities,
            'preferred_type'   => $types->keys()->first(),
            'price_range'      => $priceRange,
            'seen_property_ids'=> $seenIds,
            'interaction_count'=> $interactions->count(),
        ];
    }
}
