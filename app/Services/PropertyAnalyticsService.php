<?php

namespace App\Services\Analytics;

use App\Models\Property;
use App\Models\PropertyAnalytics;
use App\Models\PropertyView;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Service d'analytics par bien immobilier.
 * Calcule les métriques de performance pour le tableau de bord propriétaire.
 */
class PropertyAnalyticsService
{
    /**
     * Calcule et persiste les métriques d'un bien.
     * Appelé après chaque vue, favori, réservation ou visite.
     */
    public function refresh(Property $property): PropertyAnalytics
    {
        $now = now();

        // ── Vues ──────────────────────────────────────────────────────────
        $viewsTotal   = PropertyView::where('property_id', $property->id)->count();
        $views7d      = PropertyView::where('property_id', $property->id)
                                    ->where('viewed_at', '>=', $now->copy()->subDays(7))->count();
        $views30d     = PropertyView::where('property_id', $property->id)
                                    ->where('viewed_at', '>=', $now->copy()->subDays(30))->count();
        $uniqueVisitors = PropertyView::where('property_id', $property->id)
                                      ->distinct('session_id')->count('session_id');

        // ── Réservations ──────────────────────────────────────────────────
        $reservations = Reservation::where('property_id', $property->id)->count();

        // Taux de conversion : vues → réservations
        $conversionRate = $viewsTotal > 0
            ? round(($reservations / $viewsTotal) * 100, 2)
            : 0;

        // Durée moyenne avant réservation
        $avgTimeToReserve = Reservation::where('property_id', $property->id)
            ->whereNotNull('reserved_at')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (reserved_at - created_at)) / 86400) as avg_days')
            ->value('avg_days') ?? 0;

        // ── Comparaison marché ────────────────────────────────────────────
        $marketData = $this->getMarketComparison($property);

        $analytics = PropertyAnalytics::updateOrCreate(
            ['property_id' => $property->id],
            [
                'owner_id'                 => $property->owner_id,
                'views_total'              => $viewsTotal,
                'views_last_7d'            => $views7d,
                'views_last_30d'           => $views30d,
                'unique_visitors'          => $uniqueVisitors,
                'favorites_count'          => $property->favorites_count,
                'inquiries_count'          => $property->inquiries_count,
                'reservations_count'       => $reservations,
                'conversion_rate'          => $conversionRate,
                'avg_time_to_reserve_days' => round($avgTimeToReserve, 1),
                'avg_market_price'         => $marketData['avg_price'],
                'price_vs_market_pct'      => $marketData['diff_pct'],
                'last_updated_at'          => now(),
            ]
        );

        // Invalider le cache du dashboard propriétaire
        Cache::forget("owner_dashboard_{$property->owner_id}");

        return $analytics;
    }

    /**
     * Calcule les statistiques agrégées du portefeuille d'un propriétaire.
     */
    public function ownerPortfolioStats(User $owner): array
    {
        return Cache::remember("owner_dashboard_{$owner->id}", 300, function () use ($owner) {
            $properties = Property::where('owner_id', $owner->id)->withTrashed(false)->get();
            $propertyIds = $properties->pluck('id');

            // Vues totales et tendance
            $totalViews   = PropertyView::whereIn('property_id', $propertyIds)->count();
            $views7d      = PropertyView::whereIn('property_id', $propertyIds)
                                        ->where('viewed_at', '>=', now()->subDays(7))->count();
            $views7dPrev  = PropertyView::whereIn('property_id', $propertyIds)
                                        ->whereBetween('viewed_at', [now()->subDays(14), now()->subDays(7)])->count();

            // Revenus
            $revenue = \App\Models\PaymentTransaction::completed()
                ->whereHas('reservation', fn($q) => $q->whereIn('property_id', $propertyIds))
                ->sum('net_amount');

            // Réservations
            $reservations = Reservation::whereIn('property_id', $propertyIds);
            $activeRes    = $reservations->clone()->where('status', 'active')->count();
            $completedRes = $reservations->clone()->where('status', 'completed')->count();

            // Meilleures annonces (par vues)
            $topProperties = PropertyAnalytics::whereIn('property_id', $propertyIds)
                ->orderByDesc('views_last_30d')
                ->take(5)
                ->with('property:id,title,slug,cover_image_url,status,price')
                ->get();

            // Évolution des vues sur 30 jours (par jour)
            $viewsTrend = PropertyView::whereIn('property_id', $propertyIds)
                ->where('viewed_at', '>=', now()->subDays(30))
                ->selectRaw("DATE(viewed_at) as date, COUNT(*) as views")
                ->groupByRaw("DATE(viewed_at)")
                ->orderBy('date')
                ->get()
                ->pluck('views', 'date');

            return [
                'portfolio' => [
                    'total'     => $properties->count(),
                    'published' => $properties->where('status', 'published')->count(),
                    'reserved'  => $properties->where('status', 'reserved')->count(),
                    'sold'      => $properties->where('status', 'sold')->count(),
                    'draft'     => $properties->where('status', 'draft')->count(),
                ],
                'traffic' => [
                    'total_views'     => $totalViews,
                    'views_7d'        => $views7d,
                    'views_trend_pct' => $views7dPrev > 0
                        ? round((($views7d - $views7dPrev) / $views7dPrev) * 100, 1)
                        : 0,
                    'views_by_day' => $viewsTrend,
                ],
                'conversions' => [
                    'active_reservations'    => $activeRes,
                    'completed_transactions' => $completedRes,
                ],
                'revenue' => [
                    'total_net' => $revenue,
                    'currency'  => 'XAF',
                ],
                'top_properties' => $topProperties,
            ];
        });
    }

    /**
     * Analyse comparative d'un bien par rapport au marché local.
     */
    private function getMarketComparison(Property $property): array
    {
        if (! $property->city || ! $property->category_id) {
            return ['avg_price' => null, 'diff_pct' => 0];
        }

        $avgPrice = Property::published()
            ->where('city', $property->city)
            ->where('category_id', $property->category_id)
            ->where('listing_type', $property->listing_type)
            ->where('id', '!=', $property->id)
            ->avg('price');

        if (! $avgPrice) {
            return ['avg_price' => null, 'diff_pct' => 0];
        }

        $diffPct = round((($property->price - $avgPrice) / $avgPrice) * 100, 1);

        return ['avg_price' => round($avgPrice, 0), 'diff_pct' => $diffPct];
    }
}
