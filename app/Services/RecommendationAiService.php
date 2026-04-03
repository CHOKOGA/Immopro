<?php

namespace App\Services\Ai;

use App\Models\AiRecommendation;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service IA — Recommandations personnalisées.
 *
 * Construit un profil utilisateur à partir de :
 * - L'historique des biens consultés
 * - Les favoris
 * - Les réservations
 * - Les critères de recherche implicites
 *
 * Puis demande à Claude de sélectionner et scorer les meilleurs biens.
 */
class RecommendationAiService
{
    private const MODEL      = 'claude-sonnet-4-20250514';
    private const MAX_TOKENS = 1500;
    private const API_URL    = 'https://api.anthropic.com/v1/messages';
    private const MAX_RECOS  = 10;

    /**
     * Génère ou rafraîchit les recommandations pour un utilisateur.
     * Les recommandations sont valides 7 jours.
     */
    public function generateForUser(User $user): Collection
    {
        // Vérifier les recommandations actives récentes (< 6h)
        $existing = AiRecommendation::forUser($user->id)
            ->where('created_at', '>=', now()->subHours(6))
            ->with('property:id,title,slug,cover_image_url,price,city,status')
            ->get();

        if ($existing->count() >= 3) {
            return $existing;
        }

        // Invalider les anciennes recommandations
        AiRecommendation::where('user_id', $user->id)->delete();

        // Construire le profil utilisateur
        $userProfile = $this->buildUserProfile($user);

        if (empty($userProfile['signals'])) {
            // Pas encore assez de données → recommandations populaires
            return $this->getPopularProperties($user);
        }

        // Candidats à recommander (biens publiés non consultés)
        $candidates = $this->getCandidates($user, $userProfile);

        if ($candidates->isEmpty()) {
            return collect();
        }

        // Scoring IA via Claude
        $scoredRecos = $this->scoreWithClaude($user, $userProfile, $candidates);

        // Persister et retourner
        return $this->persistRecommendations($user, $scoredRecos, $userProfile);
    }

    /**
     * Construit le profil de préférences d'un utilisateur.
     */
    private function buildUserProfile(User $user): array
    {
        // Biens vus récemment (30 jours)
        $recentViews = PropertyView::where('user_id', $user->id)
            ->where('viewed_at', '>=', now()->subDays(30))
            ->with('property:id,price,city,category_id,listing_type,surface_area,bedrooms')
            ->get()
            ->pluck('property')
            ->filter();

        // Biens favoris
        $favorites = \App\Models\PropertyFavorite::where('user_id', $user->id)
            ->with('property:id,price,city,category_id,listing_type,surface_area')
            ->get()
            ->pluck('property')
            ->filter();

        // Réservations passées
        $reservations = Reservation::where('buyer_id', $user->id)
            ->with('property:id,price,city,category_id,listing_type')
            ->take(5)
            ->get()
            ->pluck('property')
            ->filter();

        if ($recentViews->isEmpty() && $favorites->isEmpty()) {
            return ['signals' => [], 'preferences' => []];
        }

        $allProperties = $recentViews->concat($favorites)->concat($reservations);

        // Déduire les préférences
        $avgPrice     = $allProperties->avg('price');
        $topCities    = $allProperties->groupBy('city')->map->count()->sortDesc()->take(3)->keys();
        $topTypes     = $allProperties->groupBy('listing_type')->map->count()->sortDesc()->keys();
        $topCategories= $allProperties->groupBy('category_id')->map->count()->sortDesc()->take(2)->keys();
        $avgSurface   = $allProperties->whereNotNull('surface_area')->avg('surface_area');

        return [
            'signals' => [
                'views_count'      => $recentViews->count(),
                'favorites_count'  => $favorites->count(),
                'reservations'     => $reservations->count(),
            ],
            'preferences' => [
                'avg_price'        => round($avgPrice ?? 0),
                'price_range_low'  => round(($avgPrice ?? 0) * 0.7),
                'price_range_high' => round(($avgPrice ?? 0) * 1.3),
                'preferred_cities' => $topCities->toArray(),
                'preferred_types'  => $topTypes->toArray(),
                'preferred_categories' => $topCategories->toArray(),
                'avg_surface'      => round($avgSurface ?? 0),
            ],
            'recently_viewed_ids' => $recentViews->pluck('id')->toArray(),
        ];
    }

    /**
     * Récupère les candidats potentiels pour la recommandation.
     */
    private function getCandidates(User $user, array $profile): Collection
    {
        $pref  = $profile['preferences'];
        $viewedIds = $profile['recently_viewed_ids'] ?? [];

        return Property::published()
            ->whereNotIn('id', $viewedIds)
            ->where('owner_id', '!=', $user->id)
            ->when(! empty($pref['preferred_cities']), fn($q) =>
                $q->whereIn('city', $pref['preferred_cities'])
            )
            ->when(! empty($pref['preferred_types']), fn($q) =>
                $q->whereIn('listing_type', $pref['preferred_types'])
            )
            ->when($pref['price_range_high'] > 0, fn($q) =>
                $q->where('price', '<=', $pref['price_range_high'] * 1.5)
            )
            ->with(['category:id,name', 'analytics:property_id,views_total,conversion_rate'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->take(30)
            ->get();
    }

    /**
     * Utilise Claude pour scorer et expliquer les recommandations.
     */
    private function scoreWithClaude(User $user, array $profile, Collection $candidates): array
    {
        $pref = $profile['preferences'];

        $candidatesJson = $candidates->map(fn($p) => [
            'id'           => $p->id,
            'title'        => $p->title,
            'city'         => $p->city,
            'district'     => $p->district,
            'price'        => $p->price,
            'surface'      => $p->surface_area,
            'bedrooms'     => $p->bedrooms,
            'type'         => $p->listing_type,
            'category'     => $p->category?->name,
            'amenities'    => array_slice($p->amenities ?? [], 0, 5),
            'views'        => $p->analytics?->views_total ?? 0,
            'conversion'   => $p->analytics?->conversion_rate ?? 0,
            'is_featured'  => $p->is_featured,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        $profileJson = json_encode([
            'avg_budget'      => $pref['avg_price'],
            'budget_range'    => [$pref['price_range_low'], $pref['price_range_high']],
            'preferred_cities'=> $pref['preferred_cities'],
            'preferred_types' => $pref['preferred_types'],
            'avg_surface'     => $pref['avg_surface'],
            'activity'        => $profile['signals'],
        ], JSON_UNESCAPED_UNICODE);

        try {
            $response = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.api_key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(25)->post(self::API_URL, [
                'model'      => self::MODEL,
                'max_tokens' => self::MAX_TOKENS,
                'system'     => $this->getRecoSystemPrompt(),
                'messages'   => [[
                    'role'    => 'user',
                    'content' => "Profil utilisateur :\n{$profileJson}\n\nCandidats disponibles :\n{$candidatesJson}\n\nRetourne UNIQUEMENT un JSON valide.",
                ]],
            ]);

            $content = $response->json('content.0.text');
            $jsonStr = preg_replace('/```json\s*|\s*```/', '', $content);
            $result  = json_decode(trim($jsonStr), true);

            if (json_last_error() === JSON_ERROR_NONE && isset($result['recommendations'])) {
                return $result['recommendations'];
            }
        } catch (\Throwable $e) {
            Log::error("RecommendationAiService: " . $e->getMessage());
        }

        // Fallback : top biens par pertinence budgétaire
        return $candidates->take(self::MAX_RECOS)->map(fn($p) => [
            'property_id'   => $p->id,
            'score'         => 50.0,
            'match_reasons' => ['Sélection automatique'],
            'type'          => 'ai_curated',
        ])->toArray();
    }

    private function getRecoSystemPrompt(): string
    {
        return <<<SYSTEM
Tu es un conseiller immobilier IA expert du marché africain.
Analyse le profil utilisateur et les biens candidats, puis sélectionne les
{MAX} meilleures recommandations en tenant compte :
- De l'adéquation budget (±30% du budget moyen)
- De la localisation (villes préférées en priorité)
- Du type de bien et des équipements
- De la popularité et du taux de conversion

Réponds UNIQUEMENT avec ce JSON :
{
  "recommendations": [
    {
      "property_id": "uuid",
      "score": 0-100,
      "match_reasons": ["raison 1", "raison 2"],
      "type": "price_match|location_match|similar_viewed|ai_curated"
    }
  ]
}
SYSTEM;
    }

    /**
     * Recommandations populaires pour les nouveaux utilisateurs.
     */
    private function getPopularProperties(User $user): Collection
    {
        $properties = Property::published()
            ->where('owner_id', '!=', $user->id)
            ->orderByDesc('is_featured')
            ->orderByDesc('views_count')
            ->take(self::MAX_RECOS)
            ->get();

        return $this->persistRecommendations($user, $properties->map(fn($p) => [
            'property_id'   => $p->id,
            'score'         => 40.0,
            'match_reasons' => ['Populaire sur la plateforme'],
            'type'          => 'ai_curated',
        ])->toArray(), ['preferences' => [], 'signals' => []]);
    }

    /**
     * Persiste les recommandations en base.
     */
    private function persistRecommendations(User $user, array $scored, array $profile): Collection
    {
        $created = collect();

        foreach (array_slice($scored, 0, self::MAX_RECOS) as $reco) {
            $created->push(AiRecommendation::create([
                'user_id'              => $user->id,
                'property_id'          => $reco['property_id'],
                'relevance_score'      => $reco['score'],
                'match_reasons'        => $reco['match_reasons'],
                'user_profile_snapshot'=> $profile['preferences'] ?? [],
                'recommendation_type'  => $reco['type'],
                'expires_at'           => now()->addDays(7),
            ]));
        }

        return $created->load('property:id,title,slug,cover_image_url,price,city,listing_type,status');
    }
}
