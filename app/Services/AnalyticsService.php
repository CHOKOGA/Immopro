<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsDailySnapshot;
use App\Models\AnalyticsPropertySnapshot;
use App\Models\LegalReview;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Service d'analytics — source de vérité pour tous les dashboards.
 * Utilise des snapshots pré-agrégés pour les vues historiques
 * et des requêtes directes (cachées) pour les métriques temps réel.
 */
class AnalyticsService
{
    // Durée de cache selon la fraîcheur requise
    private const CACHE_REALTIME  = 60;       // 1 minute  — widgets live
    private const CACHE_DASHBOARD = 300;      // 5 minutes — métriques dashboard
    private const CACHE_REPORT    = 3600;     // 1 heure   — rapports historiques

    // =========================================================================
    // DASHBOARD ADMIN
    // =========================================================================

    /**
     * Métriques globales pour le dashboard admin.
     * Mélange données temps réel et snapshots selon la période.
     */
    public function getAdminDashboard(): array
    {
        return Cache::remember('analytics:admin:dashboard', self::CACHE_DASHBOARD, function () {
            $today     = now()->toDateString();
            $thisMonth = now()->startOfMonth();

            return [
                // ── KPIs du jour ──────────────────────────────────────────
                'today' => [
                    'revenue'             => $this->revenueForPeriod(today(), today()),
                    'new_properties'      => Property::whereDate('created_at', today())->count(),
                    'new_reservations'    => Reservation::whereDate('created_at', today())->count(),
                    'new_users'           => User::whereDate('created_at', today())->count(),
                    'reviews_completed'   => LegalReview::whereDate('decided_at', today())->count(),
                ],

                // ── KPIs du mois ──────────────────────────────────────────
                'this_month' => [
                    'revenue'             => $this->revenueForPeriod($thisMonth, now()),
                    'mrr'                 => $this->calculateMrr(),
                    'properties_published'=> Property::where('status', 'published')->whereMonth('published_at', now()->month)->count(),
                    'properties_sold'     => Property::where('status', 'sold')->whereMonth('sold_at', now()->month)->count(),
                    'validation_rate'     => $this->calculateValidationRate(30),
                    'avg_sla_hours'       => $this->calculateAvgSlaHours(30),
                    'conversion_rate'     => $this->calculateConversionRate(30),
                ],

                // ── Graphiques (30 derniers jours depuis snapshots) ───────
                'revenue_chart'       => $this->getRevenueChart(30),
                'properties_chart'    => $this->getPropertiesChart(30),
                'validation_chart'    => $this->getValidationChart(30),

                // ── Répartition par provider de paiement ─────────────────
                'payment_breakdown'   => $this->getPaymentBreakdown(30),

                // ── Top villes ────────────────────────────────────────────
                'top_cities'          => $this->getTopCities(10),

                // ── Métriques globales (totaux all-time) ──────────────────
                'totals' => [
                    'properties'      => Property::count(),
                    'users'           => User::count(),
                    'transactions'    => PaymentTransaction::completed()->count(),
                    'total_revenue'   => PaymentTransaction::completed()->sum('amount'),
                    'total_commission'=> PaymentTransaction::completed()->sum('platform_fee'),
                ],
            ];
        });
    }

    /**
     * Activité temps réel (dernières 24h) — rafraîchi toutes les minutes.
     */
    public function getRealtimeActivity(int $limit = 20): array
    {
        return Cache::remember('analytics:realtime:activity', self::CACHE_REALTIME, function () use ($limit) {
            return \App\Models\ActivityEvent::recent(24)
                ->with('actor:id,first_name,last_name')
                ->limit($limit)
                ->get()
                ->map(fn($e) => [
                    'id'         => $e->id,
                    'event_type' => $e->event_type,
                    'severity'   => $e->severity,
                    'actor'      => $e->actor ? $e->actor->full_name : 'Système',
                    'payload'    => $e->payload,
                    'occurred_at'=> $e->created_at->toIso8601String(),
                    'time_ago'   => $e->created_at->diffForHumans(),
                ])
                ->toArray();
        });
    }

    /**
     * Métriques live : biens actifs, réservations en cours, SLA en risque.
     */
    public function getLiveMetrics(): array
    {
        return Cache::remember('analytics:live:metrics', self::CACHE_REALTIME, function () {
            return [
                'published_properties'  => Property::where('status', 'published')->count(),
                'reserved_properties'   => Property::where('status', 'reserved')->count(),
                'active_reservations'   => Reservation::where('status', 'active')->count(),
                'pending_reviews'       => LegalReview::whereIn('status', ['queued', 'assigned', 'in_review'])->count(),
                'sla_at_risk'           => LegalReview::nearingSla()->count(),
                'escalated_reviews'     => LegalReview::where('status', 'escalated')->count(),
                'pending_payments'      => PaymentTransaction::where('status', 'processing')->count(),
            ];
        });
    }

    // =========================================================================
    // DASHBOARD PROPRIÉTAIRE
    // =========================================================================

    /**
     * Métriques et performances du portefeuille d'un propriétaire.
     */
    public function getOwnerDashboard(string $ownerId): array
    {
        $cacheKey = "analytics:owner:{$ownerId}:dashboard";

        return Cache::remember($cacheKey, self::CACHE_DASHBOARD, function () use ($ownerId) {
            $properties = Property::where('owner_id', $ownerId)->get();
            $propertyIds = $properties->pluck('id');

            return [
                // ── Vue d'ensemble portefeuille ───────────────────────────
                'portfolio' => [
                    'total'      => $properties->count(),
                    'by_status'  => $properties->groupBy('status')->map->count(),
                    'total_value'=> $properties->sum('price'),
                ],

                // ── Performances (30 derniers jours depuis snapshots) ─────
                'performance_30d' => AnalyticsPropertySnapshot::forOwner($ownerId)
                    ->where('snapshot_date', '>=', now()->subDays(30)->toDateString())
                    ->selectRaw('
                        sum(views_count) as total_views,
                        sum(unique_visitors) as unique_visitors,
                        sum(favorites_added) as favorites,
                        sum(visits_requested) as visits,
                        sum(reservations_count) as reservations
                    ')
                    ->first()
                    ?->toArray() ?? [],

                // ── Graphique des vues par bien ───────────────────────────
                'views_chart'     => $this->getOwnerViewsChart($ownerId, 30),

                // ── Biens les plus performants ────────────────────────────
                'top_properties'  => Property::where('owner_id', $ownerId)
                    ->orderByDesc('views_count')
                    ->limit(5)
                    ->get(['id', 'title', 'slug', 'status', 'city', 'price', 'views_count', 'favorites_count']),

                // ── Revenus encaissés (transactions complétées) ───────────
                'revenues' => [
                    'total'      => PaymentTransaction::completed()->where('payee_id', $ownerId)->sum('net_amount'),
                    'this_month' => PaymentTransaction::completed()
                                        ->where('payee_id', $ownerId)
                                        ->whereMonth('completed_at', now()->month)
                                        ->sum('net_amount'),
                    'pending'    => PaymentTransaction::where('payee_id', $ownerId)
                                        ->whereIn('status', ['pending', 'processing'])
                                        ->sum('amount'),
                ],

                // ── Réservations actives ──────────────────────────────────
                'active_reservations' => Reservation::where('status', 'active')
                    ->whereIn('property_id', $propertyIds)
                    ->with('buyer:id,first_name,last_name', 'property:id,title')
                    ->get(['id', 'property_id', 'buyer_id', 'expires_at', 'property_price']),
            ];
        });
    }

    // =========================================================================
    // DASHBOARD JURIDIQUE
    // =========================================================================

    /**
     * Performances et file de travail du conseiller juridique.
     */
    public function getLegalDashboard(string $counselorId): array
    {
        return Cache::remember("analytics:legal:{$counselorId}", self::CACHE_DASHBOARD, function () use ($counselorId) {
            $myReviews = LegalReview::where('assigned_to', $counselorId);

            return [
                'workload' => [
                    'queued'         => (clone $myReviews)->whereIn('status', ['queued', 'assigned'])->count(),
                    'in_review'      => (clone $myReviews)->where('status', 'in_review')->count(),
                    'completed_month'=> (clone $myReviews)->where('status', 'completed')
                                           ->whereMonth('decided_at', now()->month)->count(),
                    'sla_at_risk'    => (clone $myReviews)->nearingSla()->count(),
                ],
                'performance' => [
                    'avg_duration_h'   => round(
                        (clone $myReviews)->completed()
                            ->whereNotNull('sla_duration_minutes')
                            ->avg('sla_duration_minutes') / 60,
                        1
                    ),
                    'approval_rate'    => $this->counselorApprovalRate($counselorId),
                    'sla_breach_rate'  => $this->counselorSlaBreachRate($counselorId),
                    'decisions_chart'  => $this->getCounselorDecisionsChart($counselorId, 30),
                ],
                'next_deadlines' => LegalReview::where('assigned_to', $counselorId)
                    ->whereNotIn('status', ['completed', 'escalated'])
                    ->orderBy('sla_deadline')
                    ->limit(5)
                    ->with('property:id,title,city')
                    ->get(['id', 'property_id', 'sla_deadline', 'priority', 'status']),
            ];
        });
    }

    // =========================================================================
    // GÉNÉRATION DES SNAPSHOTS (JOB NIGHTLY)
    // =========================================================================

    /**
     * Génère le snapshot journalier des métriques globales.
     * Appelé chaque nuit à 00:05 via le Scheduler.
     */
    public function generateDailySnapshot(Carbon $date): AnalyticsDailySnapshot
    {
        $dateStr = $date->toDateString();

        $revenue = PaymentTransaction::completed()
            ->whereDate('completed_at', $dateStr)
            ->selectRaw('
                sum(amount) as total,
                sum(platform_fee) as commissions,
                sum(case when provider = ? then amount else 0 end) as mtn,
                sum(case when provider = ? then amount else 0 end) as orange,
                sum(case when provider = ? then amount else 0 end) as bank
            ', ['mtn_momo', 'orange_money', 'bank_transfer'])
            ->first();

        $reviews = LegalReview::whereDate('decided_at', $dateStr)
            ->selectRaw('
                count(*) as total,
                sum(case when decision = ? then 1 else 0 end) as approved,
                sum(case when decision = ? then 1 else 0 end) as rejected,
                sum(case when sla_breached then 1 else 0 end) as breached,
                avg(sla_duration_minutes) as avg_minutes
            ', ['approved', 'rejected'])
            ->first();

        $views       = \App\Models\PropertyView::whereDate('viewed_at', $dateStr)->count();
        $reservations= Reservation::whereDate('created_at', $dateStr)->count();
        $convRate    = $views > 0 ? round($reservations / $views, 4) : null;

        return AnalyticsDailySnapshot::updateOrCreate(
            ['snapshot_date' => $dateStr],
            [
                'revenue_total'          => $revenue->total ?? 0,
                'revenue_commissions'    => $revenue->commissions ?? 0,
                'revenue_mtn_momo'       => $revenue->mtn ?? 0,
                'revenue_orange_money'   => $revenue->orange ?? 0,
                'revenue_bank_transfer'  => $revenue->bank ?? 0,
                'properties_submitted'   => Property::whereDate('submitted_at', $dateStr)->count(),
                'properties_published'   => Property::whereDate('published_at', $dateStr)->count(),
                'properties_reserved'    => Reservation::whereDate('created_at', $dateStr)->count(),
                'properties_sold'        => Property::where('status','sold')->whereDate('sold_at', $dateStr)->count(),
                'new_users'              => User::whereDate('created_at', $dateStr)->count(),
                'new_owners'             => User::whereHas('roles', fn($q) => $q->where('name','owner'))->whereDate('created_at', $dateStr)->count(),
                'new_buyers'             => User::whereHas('roles', fn($q) => $q->where('name','buyer'))->whereDate('created_at', $dateStr)->count(),
                'reviews_submitted'      => LegalReview::whereDate('created_at', $dateStr)->count(),
                'reviews_approved'       => $reviews->approved ?? 0,
                'reviews_rejected'       => $reviews->rejected ?? 0,
                'reviews_sla_breached'   => $reviews->breached ?? 0,
                'avg_review_hours'       => $reviews->avg_minutes ? round($reviews->avg_minutes / 60, 2) : null,
                'total_views'            => $views,
                'total_reservations'     => $reservations,
                'conversion_rate'        => $convRate,
            ]
        );
    }

    /**
     * Génère les snapshots propriétaire pour tous les biens actifs.
     */
    public function generatePropertySnapshots(Carbon $date): int
    {
        $dateStr = $date->toDateString();
        $count   = 0;

        Property::whereIn('status', ['published', 'reserved'])->each(function (Property $property) use ($dateStr, &$count) {
            $views = \App\Models\PropertyView::where('property_id', $property->id)
                ->whereDate('viewed_at', $dateStr)
                ->count();

            $unique = \App\Models\PropertyView::where('property_id', $property->id)
                ->whereDate('viewed_at', $dateStr)
                ->distinct('session_id')
                ->count('session_id');

            if ($views === 0) return; // pas de snapshot si aucune activité

            AnalyticsPropertySnapshot::updateOrCreate(
                ['property_id' => $property->id, 'snapshot_date' => $dateStr],
                [
                    'owner_id'            => $property->owner_id,
                    'views_count'         => $views,
                    'unique_visitors'     => $unique,
                    'favorites_added'     => \App\Models\PropertyFavorite::where('property_id', $property->id)->whereDate('created_at', $dateStr)->count(),
                    'visits_requested'    => \App\Models\PropertyVisit::where('property_id', $property->id)->whereDate('created_at', $dateStr)->count(),
                    'reservations_count'  => Reservation::where('property_id', $property->id)->whereDate('created_at', $dateStr)->count(),
                ]
            );
            $count++;
        });

        return $count;
    }

    // =========================================================================
    // MÉTHODES D'AGRÉGATION PRIVÉES
    // =========================================================================

    private function revenueForPeriod(Carbon|string $from, Carbon|string $to): float
    {
        return (float) PaymentTransaction::completed()
            ->whereBetween('completed_at', [$from, $to])
            ->sum('amount');
    }

    private function calculateMrr(): float
    {
        // MRR = revenus du mois en cours (commissions récurrentes sur locations)
        return (float) PaymentTransaction::completed()
            ->where('type', 'commission')
            ->whereMonth('completed_at', now()->month)
            ->sum('amount');
    }

    private function calculateValidationRate(int $days): float
    {
        $reviews = LegalReview::where('status', 'completed')
            ->where('decided_at', '>=', now()->subDays($days));

        $total    = (clone $reviews)->count();
        $approved = (clone $reviews)->where('decision', 'approved')->count();

        return $total > 0 ? round($approved / $total * 100, 1) : 0;
    }

    private function calculateAvgSlaHours(int $days): float
    {
        return round(
            LegalReview::where('status', 'completed')
                ->where('decided_at', '>=', now()->subDays($days))
                ->whereNotNull('sla_duration_minutes')
                ->avg('sla_duration_minutes') / 60,
            1
        );
    }

    private function calculateConversionRate(int $days): float
    {
        $views = AnalyticsDailySnapshot::lastDays($days)->sum('total_views');
        $reservations = AnalyticsDailySnapshot::lastDays($days)->sum('total_reservations');
        return $views > 0 ? round($reservations / $views * 100, 2) : 0;
    }

    private function getRevenueChart(int $days): array
    {
        return AnalyticsDailySnapshot::lastDays($days)
            ->get(['snapshot_date', 'revenue_total', 'revenue_commissions'])
            ->map(fn($s) => [
                'date'        => $s->snapshot_date->format('d/m'),
                'revenue'     => $s->revenue_total,
                'commissions' => $s->revenue_commissions,
            ])
            ->toArray();
    }

    private function getPropertiesChart(int $days): array
    {
        return AnalyticsDailySnapshot::lastDays($days)
            ->get(['snapshot_date', 'properties_submitted', 'properties_published', 'properties_sold'])
            ->map(fn($s) => [
                'date'       => $s->snapshot_date->format('d/m'),
                'submitted'  => $s->properties_submitted,
                'published'  => $s->properties_published,
                'sold'       => $s->properties_sold,
            ])
            ->toArray();
    }

    private function getValidationChart(int $days): array
    {
        return AnalyticsDailySnapshot::lastDays($days)
            ->get(['snapshot_date', 'reviews_approved', 'reviews_rejected', 'reviews_sla_breached'])
            ->map(fn($s) => [
                'date'     => $s->snapshot_date->format('d/m'),
                'approved' => $s->reviews_approved,
                'rejected' => $s->reviews_rejected,
                'breached' => $s->reviews_sla_breached,
            ])
            ->toArray();
    }

    private function getPaymentBreakdown(int $days): array
    {
        return PaymentTransaction::completed()
            ->where('completed_at', '>=', now()->subDays($days))
            ->selectRaw('provider, count(*) as count, sum(amount) as volume, sum(platform_fee) as commissions')
            ->groupBy('provider')
            ->get()
            ->map(fn($r) => [
                'provider'    => $r->provider,
                'count'       => $r->count,
                'volume'      => $r->volume,
                'commissions' => $r->commissions,
            ])
            ->toArray();
    }

    private function getTopCities(int $limit): array
    {
        return Property::where('status', 'published')
            ->selectRaw('city, count(*) as count, avg(price) as avg_price, sum(views_count) as views')
            ->groupBy('city')
            ->orderByDesc('count')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    private function getOwnerViewsChart(string $ownerId, int $days): array
    {
        return AnalyticsPropertySnapshot::forOwner($ownerId)
            ->where('snapshot_date', '>=', now()->subDays($days)->toDateString())
            ->selectRaw('snapshot_date, sum(views_count) as views, sum(unique_visitors) as visitors')
            ->groupBy('snapshot_date')
            ->orderBy('snapshot_date')
            ->get()
            ->map(fn($s) => [
                'date'     => $s->snapshot_date->format('d/m'),
                'views'    => $s->views,
                'visitors' => $s->visitors,
            ])
            ->toArray();
    }

    private function counselorApprovalRate(string $counselorId): float
    {
        $total    = LegalReview::where('assigned_to', $counselorId)->where('status', 'completed')->count();
        $approved = LegalReview::where('assigned_to', $counselorId)->where('decision', 'approved')->count();
        return $total > 0 ? round($approved / $total * 100, 1) : 0;
    }

    private function counselorSlaBreachRate(string $counselorId): float
    {
        $total   = LegalReview::where('assigned_to', $counselorId)->count();
        $breached= LegalReview::where('assigned_to', $counselorId)->where('sla_breached', true)->count();
        return $total > 0 ? round($breached / $total * 100, 1) : 0;
    }

    private function getCounselorDecisionsChart(string $counselorId, int $days): array
    {
        return LegalReview::where('assigned_to', $counselorId)
            ->where('status', 'completed')
            ->where('decided_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(decided_at) as date, decision, count(*) as count')
            ->groupBy('date', 'decision')
            ->orderBy('date')
            ->get()
            ->groupBy('date')
            ->map(fn($group, $date) => [
                'date'     => $date,
                'approved' => $group->where('decision', 'approved')->sum('count'),
                'rejected' => $group->where('decision', 'rejected')->sum('count'),
                'revision' => $group->where('decision', 'revision_required')->sum('count'),
            ])
            ->values()
            ->toArray();
    }

    /**
     * Invalide le cache d'un dashboard spécifique.
     */
    public function invalidateCache(string $scope, ?string $id = null): void
    {
        $key = match ($scope) {
            'admin'  => 'analytics:admin:dashboard',
            'owner'  => "analytics:owner:{$id}:dashboard",
            'legal'  => "analytics:legal:{$id}",
            'live'   => 'analytics:live:metrics',
            default  => null,
        };

        if ($key) Cache::forget($key);
    }
}
