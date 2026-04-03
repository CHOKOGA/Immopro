<?php

namespace App\Services\Ai;

use App\Models\AiPriceEstimate;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service IA — Estimation de prix immobiliers.
 *
 * Utilise l'API Claude pour analyser :
 * - Les transactions récentes dans la même zone
 * - Les caractéristiques du bien (surface, type, équipements)
 * - Les tendances du marché local
 * - Les biens comparables publiés
 *
 * Retourne une fourchette de prix avec niveau de confiance et explication.
 */
class PricingAiService
{
    private const MODEL         = 'claude-sonnet-4-20250514';
    private const CACHE_TTL     = 86400 * 30; // 30 jours
    private const MAX_TOKENS    = 2000;
    private const API_URL       = 'https://api.anthropic.com/v1/messages';

    /**
     * Génère une estimation de prix pour un bien immobilier.
     * Utilise le cache pour éviter les appels API redondants.
     *
     * @throws \RuntimeException si l'API est indisponible
     */
    public function estimate(Property $property, User $requestedBy): AiPriceEstimate
    {
        // Vérifier si une estimation valide existe déjà
        $existing = AiPriceEstimate::valid()
            ->where('property_id', $property->id)
            ->latest()
            ->first();

        if ($existing) {
            return $existing;
        }

        // Collecter les données de marché
        $marketData = $this->collectMarketData($property);

        // Appel à l'API Claude
        $aiResult = $this->callClaudeForPricing($property, $marketData);

        // Persister le résultat
        return AiPriceEstimate::create([
            'property_id'           => $property->id,
            'requested_by'          => $requestedBy->id,
            'estimated_price'       => $aiResult['estimated_price'],
            'price_low'             => $aiResult['price_low'],
            'price_high'            => $aiResult['price_high'],
            'currency'              => $property->currency ?? 'XAF',
            'confidence_score'      => $aiResult['confidence_score'],
            'confidence_level'      => $this->scoreToLevel($aiResult['confidence_score']),
            'comparable_properties' => $aiResult['comparable_properties'],
            'market_factors'        => $aiResult['market_factors'],
            'reasoning'             => $aiResult['reasoning'],
            'price_trend'           => $aiResult['price_trend'],
            'comparable_count'      => count($aiResult['comparable_properties']),
            'model_used'            => self::MODEL,
            'tokens_used'           => $aiResult['tokens_used'] ?? null,
            'valid_until'           => now()->addDays(30),
        ]);
    }

    /**
     * Collecte les données de marché nécessaires à l'estimation.
     */
    private function collectMarketData(Property $property): array
    {
        $cacheKey = "market_data_{$property->city}_{$property->category_id}_{$property->listing_type}";

        return Cache::remember($cacheKey, 3600, function () use ($property) {
            // Biens comparables publiés dans la même ville et même catégorie
            $comparables = Property::published()
                ->where('city', $property->city)
                ->where('category_id', $property->category_id)
                ->where('listing_type', $property->listing_type)
                ->where('id', '!=', $property->id)
                ->when($property->surface_area, fn($q) =>
                    $q->whereBetween('surface_area', [
                        $property->surface_area * 0.6,
                        $property->surface_area * 1.4,
                    ])
                )
                ->orderByDesc('published_at')
                ->take(10)
                ->get(['id', 'title', 'price', 'surface_area', 'bedrooms', 'district', 'amenities', 'published_at']);

            // Transactions récentes (prix réels de vente)
            $recentTransactions = \App\Models\PaymentTransaction::completed()
                ->whereHas('reservation.property', fn($q) =>
                    $q->where('city', $property->city)
                      ->where('category_id', $property->category_id)
                      ->where('listing_type', $property->listing_type)
                )
                ->where('completed_at', '>=', now()->subMonths(6))
                ->with('reservation.property:id,price,surface_area')
                ->take(20)
                ->get();

            // Statistiques agrégées
            $avgPrice    = $comparables->avg('price');
            $medianPrice = $comparables->median('price');
            $pricePerSqm = $comparables->filter(fn($p) => $p->surface_area > 0)
                ->map(fn($p) => $p->price / $p->surface_area)
                ->avg();

            return [
                'comparables'          => $comparables->map(fn($p) => [
                    'id'          => $p->id,
                    'price'       => $p->price,
                    'surface'     => $p->surface_area,
                    'bedrooms'    => $p->bedrooms,
                    'district'    => $p->district,
                    'amenities'   => $p->amenities ?? [],
                    'published'   => $p->published_at?->diffForHumans(),
                ])->toArray(),
                'market_stats' => [
                    'avg_price'       => round($avgPrice ?? 0),
                    'median_price'    => round($medianPrice ?? 0),
                    'avg_price_per_sqm'=> round($pricePerSqm ?? 0),
                    'sample_size'     => $comparables->count(),
                    'transaction_count'=> $recentTransactions->count(),
                ],
                'recent_transactions' => $recentTransactions->map(fn($tx) => [
                    'price'   => $tx->reservation->property->price ?? 0,
                    'surface' => $tx->reservation->property->surface_area ?? 0,
                    'date'    => $tx->completed_at->format('Y-m-d'),
                ])->toArray(),
            ];
        });
    }

    /**
     * Appelle l'API Claude pour générer l'estimation.
     * Retourne un tableau structuré avec tous les résultats.
     */
    private function callClaudeForPricing(Property $property, array $marketData): array
    {
        $prompt = $this->buildPricingPrompt($property, $marketData);

        try {
            $response = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.api_key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(30)->post(self::API_URL, [
                'model'      => self::MODEL,
                'max_tokens' => self::MAX_TOKENS,
                'system'     => $this->getPricingSystemPrompt(),
                'messages'   => [['role' => 'user', 'content' => $prompt]],
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException("Claude API error: " . $response->status());
            }

            $content    = $response->json('content.0.text');
            $tokensUsed = $response->json('usage.input_tokens', 0)
                        + $response->json('usage.output_tokens', 0);

            // Nettoyer le JSON retourné
            $jsonStr = preg_replace('/```json\s*|\s*```/', '', $content);
            $result  = json_decode(trim($jsonStr), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException("JSON parse error: " . json_last_error_msg());
            }

            $result['tokens_used'] = $tokensUsed;
            return $result;

        } catch (\Throwable $e) {
            Log::error("PricingAiService: " . $e->getMessage());

            // Fallback statistique basé sur les données de marché
            return $this->statisticalFallback($property, $marketData);
        }
    }

    /**
     * Construit le prompt d'estimation pour Claude.
     */
    private function buildPricingPrompt(Property $property, array $marketData): string
    {
        $stats = $marketData['market_stats'];

        return <<<PROMPT
Analyse ce bien immobilier et estime son prix de marché.

## Bien à estimer
- Titre : {$property->title}
- Type : {$property->listing_type} ({$property->category?->name})
- Ville : {$property->city} ({$property->district})
- Surface : {$property->surface_area} m²
- Chambres : {$property->bedrooms} | Salles de bain : {$property->bathrooms}
- Étage : {$property->floor_number}/{$property->total_floors}
- Année construction : {$property->construction_year}
- Équipements : {$this->formatAmenities($property->amenities)}
- Prix demandé par le propriétaire : {$property->formatted_price}

## Marché local ({$property->city} — {$property->category?->name})
- Biens comparables analysés : {$stats['sample_size']}
- Prix moyen : {$stats['avg_price']} XAF
- Prix médian : {$stats['median_price']} XAF
- Prix moyen/m² : {$stats['avg_price_per_sqm']} XAF/m²
- Transactions récentes : {$stats['transaction_count']} sur 6 mois

## Biens comparables (extraits)
{$this->formatComparables($marketData['comparables'])}

Réponds UNIQUEMENT avec un objet JSON valide (sans markdown) avec cette structure exacte :
{
  "estimated_price": <nombre entier en XAF>,
  "price_low": <borne basse fourchette>,
  "price_high": <borne haute fourchette>,
  "confidence_score": <0-100>,
  "comparable_properties": [{"id":"...","price":...,"surface":...,"similarity_pct":...}],
  "market_factors": [{"factor":"...","impact":"positive|negative|neutral","weight":...}],
  "reasoning": "<explication détaillée en français, 3-5 phrases>",
  "price_trend": [{"period":"...","avg_price":...,"trend":"up|down|stable"}]
}
PROMPT;
    }

    private function getPricingSystemPrompt(): string
    {
        return <<<SYSTEM
Tu es un expert en évaluation immobilière africaine, spécialisé dans les marchés
d'Afrique centrale et occidentale (Cameroun, Côte d'Ivoire, Sénégal, etc.).

Tes estimations sont basées sur :
- Les données de marché fournies (transactions réelles, biens comparables)
- Les spécificités des marchés immobiliers africains (forte demande urbaine, pénurie de logements formels)
- Les facteurs locaux : infrastructure, sécurité, accès aux services

RÈGLES :
- Réponds UNIQUEMENT avec le JSON demandé, sans texte avant ni après
- Ne jamais inventer des données de transaction si les données réelles sont insuffisantes
- Indiquer un faible niveau de confiance si peu de comparables sont disponibles
- Les prix sont en XAF (Franc CFA)
- Être conservateur si le marché manque de données (< 3 comparables)
SYSTEM;
    }

    /**
     * Fallback statistique si l'API Claude est indisponible.
     */
    private function statisticalFallback(Property $property, array $marketData): array
    {
        $stats = $marketData['market_stats'];
        $avgPricePerSqm = $stats['avg_price_per_sqm'];
        $surface = $property->surface_area ?? 100;

        if ($avgPricePerSqm > 0 && $surface > 0) {
            $estimated = $avgPricePerSqm * $surface;
        } else {
            $estimated = $stats['median_price'] ?? $property->price;
        }

        $margin = 0.15; // ±15% de marge

        return [
            'estimated_price'       => (int) $estimated,
            'price_low'             => (int) ($estimated * (1 - $margin)),
            'price_high'            => (int) ($estimated * (1 + $margin)),
            'confidence_score'      => $stats['sample_size'] >= 5 ? 55 : 30,
            'comparable_properties' => array_slice($marketData['comparables'], 0, 3),
            'market_factors'        => [['factor' => 'Estimation statistique', 'impact' => 'neutral', 'weight' => 1.0]],
            'reasoning'             => "Estimation statistique basée sur {$stats['sample_size']} biens comparables. Prix moyen/m² : {$stats['avg_price_per_sqm']} XAF.",
            'price_trend'           => [],
            'tokens_used'           => 0,
        ];
    }

    private function formatAmenities(?array $amenities): string
    {
        return empty($amenities) ? 'Aucun spécifié' : implode(', ', array_slice($amenities, 0, 5));
    }

    private function formatComparables(array $comparables): string
    {
        return collect($comparables)->take(5)->map(fn($c) =>
            "- {$c['price']} XAF | {$c['surface']}m² | {$c['bedrooms']} ch. | {$c['district']} | {$c['published']}"
        )->implode("\n");
    }

    private function scoreToLevel(int $score): string
    {
        return match (true) {
            $score >= 80 => 'very_high',
            $score >= 65 => 'high',
            $score >= 45 => 'medium',
            default      => 'low',
        };
    }
}
