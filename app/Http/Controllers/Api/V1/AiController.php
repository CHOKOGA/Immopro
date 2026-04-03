<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiAnomaly;
use App\Models\AiRecommendation;
use App\Models\Property;
use App\Models\PropertyDocument;
use App\Services\Ai\AnomalyDetectionService;
use App\Services\Ai\DocumentAnalysisAiService;
use App\Services\Ai\PricingAiService;
use App\Services\Ai\RecommendationAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Module IA (Module 8).
 * Expose l'estimation de prix, recommandations, anomalies et analyse documentaire.
 */
class AiController extends Controller
{
    public function __construct(
        private readonly PricingAiService          $pricingService,
        private readonly RecommendationAiService   $recommendationService,
        private readonly AnomalyDetectionService   $anomalyService,
        private readonly DocumentAnalysisAiService $documentAnalysisService,
    ) {}

    // =========================================================================
    // POST /api/v1/properties/{property}/ai/price-estimate
    // =========================================================================

    /**
     * Génère une estimation de prix IA pour un bien.
     * Utilise le cache 30 jours — ne facture qu'un appel par mois.
     *
     * @response 200 { data: PriceEstimate }
     */
    public function priceEstimate(Property $property): JsonResponse
    {
        $user = auth()->user();

        // Seuls le propriétaire et l'admin peuvent demander une estimation
        if ($property->owner_id !== $user->id && ! $user->hasRole('admin')) {
            abort(403, 'Accès réservé au propriétaire.');
        }

        $estimate = $this->pricingService->estimate($property, $user);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                    => $estimate->id,
                'estimated_price'       => $estimate->estimated_price,
                'formatted_range'       => $estimate->formatted_range,
                'price_low'             => $estimate->price_low,
                'price_high'            => $estimate->price_high,
                'currency'              => $estimate->currency,
                'confidence_score'      => $estimate->confidence_score,
                'confidence_level'      => $estimate->confidence_level,
                'confidence_badge'      => $estimate->confidence_badge,
                'comparable_count'      => $estimate->comparable_count,
                'reasoning'             => $estimate->reasoning,
                'market_factors'        => $estimate->market_factors,
                'price_trend'           => $estimate->price_trend,
                'comparable_properties' => $estimate->comparable_properties,
                'valid_until'           => $estimate->valid_until->toIso8601String(),
                'is_fresh'              => $estimate->created_at->gt(now()->subHour()),
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/me/recommendations
    // =========================================================================

    /**
     * Retourne les recommandations personnalisées pour l'utilisateur connecté.
     * Génère de nouvelles recommandations si les existantes ont > 6h.
     *
     * @response 200 { data: Recommendation[] }
     */
    public function recommendations(): JsonResponse
    {
        $user  = auth()->user();
        $recos = $this->recommendationService->generateForUser($user);

        return response()->json([
            'success' => true,
            'data'    => $recos->map(fn($r) => [
                'id'                  => $r->id,
                'relevance_score'     => $r->relevance_score,
                'match_reasons'       => $r->match_reasons,
                'recommendation_type' => $r->recommendation_type,
                'property'            => $r->property ? [
                    'id'             => $r->property->id,
                    'title'          => $r->property->title,
                    'slug'           => $r->property->slug,
                    'cover_image_url'=> $r->property->cover_image_url,
                    'price'          => $r->property->price,
                    'formatted_price'=> $r->property->formatted_price,
                    'city'           => $r->property->city,
                    'listing_type'   => $r->property->listing_type,
                    'status'         => $r->property->status,
                ] : null,
            ])->filter(fn($r) => $r['property'] !== null)->values(),
        ]);
    }

    // =========================================================================
    // POST /api/v1/recommendations/{recommendation}/click
    // =========================================================================

    /**
     * Enregistre un clic sur une recommandation (pour améliorer le modèle).
     *
     * @response 200 { success: true }
     */
    public function trackRecommendationClick(AiRecommendation $recommendation): JsonResponse
    {
        if ($recommendation->user_id === auth()->id()) {
            $recommendation->markClicked();
        }

        return response()->json(['success' => true]);
    }

    // =========================================================================
    // POST /api/v1/documents/{document}/ai/analyze
    // =========================================================================

    /**
     * Lance l'analyse IA d'un document (conseiller juridique et admin).
     * Utilise Claude Vision pour analyser PDFs et images.
     *
     * @response 200 { data: DocumentAnalysis }
     */
    public function analyzeDocument(PropertyDocument $document): JsonResponse
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['legal', 'admin'])) {
            abort(403, 'Analyse IA réservée aux conseillers et administrateurs.');
        }

        $analysis = $this->documentAnalysisService->analyze($document);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                     => $analysis->id,
                'is_authentic'           => $analysis->is_authentic,
                'authenticity_score'     => $analysis->authenticity_score,
                'document_type_detected' => $analysis->document_type_detected,
                'matches_declared_type'  => $analysis->matches_declared_type,
                'has_red_flags'          => $analysis->has_red_flags,
                'red_flags'              => $analysis->red_flags,
                'missing_fields'         => $analysis->missing_fields,
                'extracted_data'         => $analysis->extracted_data,
                'ai_summary'             => $analysis->ai_summary,
                'analyzed_at'            => $analysis->created_at->toIso8601String(),
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/admin/ai/anomalies
    // =========================================================================

    /**
     * Liste les anomalies détectées (admin uniquement).
     *
     * @response 200 { data: Anomaly[] }
     */
    public function anomalies(Request $request): JsonResponse
    {
        $request->validate([
            'severity' => 'sometimes|in:low,medium,high,critical',
            'type'     => 'sometimes|in:price_manipulation,document_forgery,suspicious_activity,data_inconsistency,duplicate_listing',
            'status'   => 'sometimes|in:open,investigating,resolved,false_positive',
        ]);

        $anomalies = AiAnomaly::with(['property:id,title,slug,city', 'user:id,first_name,last_name'])
            ->when($request->severity, fn($q, $s) => $q->where('severity', $s))
            ->when($request->type,     fn($q, $t) => $q->where('anomaly_type', $t))
            ->when($request->status,   fn($q, $s) => $q->where('status', $s))
            ->orderByDesc('risk_score')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $anomalies]);
    }

    // =========================================================================
    // POST /api/v1/admin/ai/anomalies/{anomaly}/resolve
    // =========================================================================

    /**
     * Résout ou marque en faux positif une anomalie.
     *
     * @response 200 { message }
     */
    public function resolveAnomaly(Request $request, AiAnomaly $anomaly): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:resolve,false_positive',
            'notes'  => 'required|string|min:10|max:1000',
        ]);

        if ($request->input('action') === 'resolve') {
            $anomaly->resolve(auth()->user(), $request->input('notes'));
        } else {
            $anomaly->markFalsePositive(auth()->user(), $request->input('notes'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Anomalie mise à jour.',
            'data'    => ['status' => $anomaly->fresh()->status],
        ]);
    }

    // =========================================================================
    // POST /api/v1/properties/{property}/ai/detect-anomalies
    // =========================================================================

    /**
     * Déclenche une analyse d'anomalies sur un bien (admin uniquement).
     *
     * @response 200 { data: { anomaly_detected: bool, anomaly? } }
     */
    public function detectPropertyAnomalies(Property $property): JsonResponse
    {
        abort_if(! auth()->user()->hasRole('admin'), 403);

        $priceAnomaly     = $this->anomalyService->analyzeProperty($property);
        $duplicateAnomaly = $this->anomalyService->detectDuplicateListings($property);

        $anomalies = array_filter([$priceAnomaly, $duplicateAnomaly]);

        return response()->json([
            'success'          => true,
            'data'             => [
                'anomaly_detected' => ! empty($anomalies),
                'anomalies_count'  => count($anomalies),
                'anomalies'        => collect($anomalies)->map(fn($a) => [
                    'id'          => $a->id,
                    'type'        => $a->anomaly_type,
                    'severity'    => $a->severity,
                    'risk_score'  => $a->risk_score,
                    'description' => $a->description,
                ])->values(),
            ],
        ]);
    }
}
