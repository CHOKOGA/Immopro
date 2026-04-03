<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Dashboards & Analytics (Module 7).
 * Expose les métriques pour admin, propriétaire et conseiller juridique.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService,
        private readonly ReportService    $reportService,
    ) {}

    // =========================================================================
    // DASHBOARD ADMIN
    // =========================================================================

    /**
     * GET /api/v1/admin/dashboard
     * Métriques globales de la plateforme.
     *
     * @response 200 { data: AdminDashboard }
     */
    public function adminDashboard(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->analyticsService->getAdminDashboard(),
        ]);
    }

    /**
     * GET /api/v1/admin/dashboard/live
     * Métriques en temps réel (rafraîchies toutes les 60s).
     *
     * @response 200 { data: LiveMetrics }
     */
    public function liveMetrics(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->analyticsService->getLiveMetrics(),
        ]);
    }

    /**
     * GET /api/v1/admin/dashboard/activity
     * Fil d'activité des dernières 24h.
     *
     * @response 200 { data: ActivityEvent[] }
     */
    public function realtimeActivity(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 20);

        return response()->json([
            'success' => true,
            'data'    => $this->analyticsService->getRealtimeActivity(min($limit, 100)),
        ]);
    }

    // =========================================================================
    // DASHBOARD PROPRIÉTAIRE
    // =========================================================================

    /**
     * GET /api/v1/owner/dashboard
     * Performances du portefeuille du propriétaire connecté.
     *
     * @response 200 { data: OwnerDashboard }
     */
    public function ownerDashboard(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->analyticsService->getOwnerDashboard($request->user()->id),
        ]);
    }

    // =========================================================================
    // DASHBOARD JURIDIQUE
    // =========================================================================

    /**
     * GET /api/v1/legal/dashboard
     * Charge de travail et performances du conseiller connecté.
     *
     * @response 200 { data: LegalDashboard }
     */
    public function legalDashboard(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->analyticsService->getLegalDashboard($request->user()->id),
        ]);
    }

    // =========================================================================
    // EXPORTS & RAPPORTS
    // =========================================================================

    /**
     * GET /api/v1/admin/reports/monthly?month=2025-01
     * Génère et retourne l'URL du rapport PDF mensuel.
     *
     * @response 200 { data: { url, expires_at } }
     */
    public function monthlyReport(Request $request): JsonResponse
    {
        $request->validate([
            'month' => 'required|date_format:Y-m',
        ]);

        $month = Carbon::parse($request->input('month') . '-01');

        // Vérifier que le mois est complet (pas le mois courant sauf fin de mois)
        if ($month->isSameMonth(now()) && now()->day < 25) {
            return response()->json([
                'success' => false,
                'message' => 'Le rapport mensuel est disponible après le 25 du mois.',
            ], 422);
        }

        $url = $this->reportService->generateMonthlyPdfReport($month);

        return response()->json([
            'success' => true,
            'data'    => [
                'url'        => $url,
                'expires_at' => now()->addHour()->toIso8601String(),
                'month'      => $month->format('F Y'),
            ],
        ]);
    }

    /**
     * GET /api/v1/owner/reports/export?from=2025-01-01&to=2025-01-31
     * Export Excel des données de performance du propriétaire.
     *
     * @response 200 BinaryFileResponse (application/vnd.openxmlformats-officedocument.spreadsheetml.sheet)
     */
    public function ownerExcelExport(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $filepath = $this->reportService->generateOwnerExcelExport(
            $request->user(),
            Carbon::parse($request->input('from')),
            Carbon::parse($request->input('to'))
        );

        return response()->download(
            $filepath,
            'performances-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend();
    }

    /**
     * POST /api/v1/admin/dashboard/cache/invalidate
     * Invalide manuellement le cache d'un dashboard (utile après backfill).
     *
     * @response 200 { message }
     */
    public function invalidateCache(Request $request): JsonResponse
    {
        $request->validate([
            'scope' => 'required|in:admin,owner,legal,live,all',
            'id'    => 'sometimes|uuid',
        ]);

        $scope = $request->input('scope');

        if ($scope === 'all') {
            foreach (['admin', 'live'] as $s) {
                $this->analyticsService->invalidateCache($s);
            }
        } else {
            $this->analyticsService->invalidateCache($scope, $request->input('id'));
        }

        return response()->json([
            'success' => true,
            'message' => "Cache '{$scope}' invalidé.",
        ]);
    }

    // =========================================================================
    // MÉTRIQUES PUBLIQUES (carte, SEO)
    // =========================================================================

    /**
     * GET /api/v1/stats/public
     * Statistiques publiques pour la page d'accueil.
     *
     * @response 200 { data: { properties, users, cities, transactions } }
     */
    public function publicStats(): JsonResponse
    {
        $data = cache()->remember('stats:public', 3600, fn() => [
            'properties_published' => \App\Models\Property::where('status', 'published')->count(),
            'total_users'          => \App\Models\User::count(),
            'cities_covered'       => \App\Models\Property::where('status', 'published')->distinct('city')->count('city'),
            'transactions_volume'  => number_format(
                \App\Models\PaymentTransaction::completed()->sum('amount'),
                0, ',', ' '
            ) . ' XAF',
        ]);

        return response()->json(['success' => true, 'data' => $data]);
    }
}
