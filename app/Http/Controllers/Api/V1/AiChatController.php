<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiAnomalyReport;
use App\Models\AiRequestLog;
use App\Models\Property;
use App\Models\User;
use App\Services\Ai\ClaudeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Contrôleur REST — Chat IA contextuel (Module 8).
 * Endpoint d'assistant conversationnel + revue des rapports d'anomalies.
 */
class AiChatController extends Controller
{
    // Contextes système par type
    private const SYSTEM_PROMPTS = [
        'property' => <<<'PROMPT'
Tu es un expert immobilier africain spécialisé sur les marchés du Cameroun, de la Côte d'Ivoire
et du Sénégal. Tu analyses des biens immobiliers et réponds aux questions des conseillers
juridiques et des acheteurs. Sois précis, concis (3-5 paragraphes max) et structure tes
réponses avec des points clés quand approprié. Tu parles français.
PROMPT,

        'legal_review' => <<<'PROMPT'
Tu es un conseiller juridique spécialisé en droit immobilier africain (OHADA, droit foncier
camerounais, BCEAO). Tu analyses des dossiers de validation et identifies les risques,
documents manquants et points de vigilance. Réponds de façon structurée et professionnelle.
PROMPT,

        'market' => <<<'PROMPT'
Tu es un analyste du marché immobilier africain avec une expertise sur les grandes villes
(Douala, Yaoundé, Abidjan, Dakar). Tu analyses les tendances, les prix et les opportunités
d'investissement. Base-toi sur les données contextuelles fournies. Parles français.
PROMPT,

        'general' => <<<'PROMPT'
Tu es un assistant de la plateforme ImmoAfrica, spécialisé dans l'immobilier africain
francophone. Tu aides les utilisateurs à comprendre les processus (validation, réservation,
paiement Mobile Money) et réponds à leurs questions de manière claire et accessible.
PROMPT,
    ];

    public function __construct(
        private readonly ClaudeService $claudeService,
    ) {}

    // =========================================================================
    // POST /api/v1/ai/chat
    // =========================================================================

    /**
     * Répond à un message de l'assistant IA avec contexte optionnel.
     *
     * @response 200 { data: { response: string, tokens_used: int, from_cache: bool } }
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message'          => 'required|string|min:3|max:2000',
            'context.type'     => 'sometimes|in:property,legal_review,market,general',
            'context.id'       => 'sometimes|uuid',
            'context.metadata' => 'sometimes|array',
            'history'          => 'sometimes|array|max:10',
            'history.*.role'   => 'required_with:history|in:user,assistant',
            'history.*.content'=> 'required_with:history|string|max:2000',
        ]);

        $message     = $request->input('message');
        $contextType = $request->input('context.type', 'general');
        $contextId   = $request->input('context.id');
        $history     = $request->input('history', []);

        // ── Cache : éviter les appels LLM répétitifs ──────────────────────
        $cacheKey = 'ai_chat:' . md5($message . $contextType . $contextId . json_encode($history));

        if ($cached = Cache::get($cacheKey)) {
            $this->logRequest($request->user(), 'chat', 0, true);
            return response()->json([
                'success' => true,
                'data'    => [...$cached, 'from_cache' => true],
            ]);
        }

        // ── Enrichir le contexte avec les données du bien si fourni ───────
        $enrichedContext = '';
        if ($contextId && $contextType === 'property') {
            $property = Property::with(['category', 'owner:id,first_name,last_name'])->find($contextId);
            if ($property) {
                $enrichedContext = "\n\nCONTEXTE DU BIEN :\n" . json_encode([
                    'titre'       => $property->title,
                    'type'        => $property->listing_type,
                    'ville'       => $property->city,
                    'quartier'    => $property->district,
                    'prix'        => $property->formatted_price,
                    'surface'     => $property->surface_area . ' m²',
                    'chambres'    => $property->bedrooms,
                    'statut'      => $property->status,
                    'description' => Str::limit($property->description, 500),
                ], JSON_UNESCAPED_UNICODE);
            }
        }

        // ── Construction du prompt avec l'historique ──────────────────────
        $systemPrompt = self::SYSTEM_PROMPTS[$contextType] . $enrichedContext;

        // Reformater l'historique pour Claude
        $conversationHistory = '';
        foreach ($history as $turn) {
            $role = $turn['role'] === 'user' ? 'Utilisateur' : 'Assistant';
            $conversationHistory .= "\n{$role}: {$turn['content']}";
        }

        $userMessage = $conversationHistory
            ? $conversationHistory . "\nUtilisateur: " . $message
            : $message;

        // ── Appel Claude ──────────────────────────────────────────────────
        $startTime = microtime(true);

        $response = $this->claudeService->ask(
            systemPrompt: $systemPrompt,
            userMessage:  $userMessage,
            maxTokens:    1000,
        );

        $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);

        // Estimation du coût (claude-sonnet-4-6 : ~$3/MTok input, ~$15/MTok output)
        $inputTokens  = (int) (strlen($systemPrompt . $userMessage) / 4);
        $outputTokens = (int) (strlen($response) / 4);
        $costUsd      = ($inputTokens / 1_000_000) * 3 + ($outputTokens / 1_000_000) * 15;

        // ── Mise en cache (TTL 1h pour les questions générales) ───────────
        $result = ['response' => $response, 'tokens_used' => $inputTokens + $outputTokens];
        Cache::put($cacheKey, $result, now()->addHour());

        // ── Journal de l'appel ────────────────────────────────────────────
        $this->logRequest($request->user(), 'chat', $inputTokens + $outputTokens, false, $costUsd, $responseTimeMs);

        return response()->json([
            'success' => true,
            'data'    => [...$result, 'from_cache' => false],
        ]);
    }

    // =========================================================================
    // GET /api/v1/ai/anomalies — Liste des rapports d'anomalies (admin)
    // =========================================================================

    /**
     * Retourne les rapports d'anomalies ouverts pour le dashboard admin.
     *
     * @response 200 { data: AiAnomalyReport[] }
     */
    public function anomalyReports(Request $request): JsonResponse
    {
        $reports = AiAnomalyReport::open()
            ->highRisk()
            ->with(['property:id,title,slug,city', 'reviewedBy:id,first_name,last_name'])
            ->when($request->input('scope'), fn($q, $s) => $q->where('scope', $s))
            ->orderByDesc('risk_score')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $reports]);
    }

    // =========================================================================
    // POST /api/v1/ai/anomalies/{report}/review — Marquer une anomalie
    // =========================================================================

    /**
     * Le conseiller/admin marque un rapport d'anomalie comme revu.
     *
     * @response 200 { message }
     */
    public function reviewAnomaly(Request $request, AiAnomalyReport $report): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:reviewed,dismissed,escalated',
            'notes'  => 'sometimes|string|max:2000',
        ]);

        $report->update([
            'status'          => $request->input('status'),
            'reviewed_by'     => $request->user()->id,
            'reviewed_at'     => now(),
            'reviewer_notes'  => $request->input('notes'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rapport d\'anomalie mis à jour.',
        ]);
    }

    // =========================================================================
    // GET /api/v1/admin/ai/stats — Statistiques de coût LLM (admin)
    // =========================================================================

    /**
     * Statistiques des appels LLM pour le suivi des coûts.
     *
     * @response 200 { data: AiCostStats }
     */
    public function costStats(Request $request): JsonResponse
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $stats = AiRequestLog::getCostStats(
            \Carbon\Carbon::parse($request->input('from')),
            \Carbon\Carbon::parse($request->input('to'))
        );

        return response()->json(['success' => true, 'data' => $stats]);
    }

    // =========================================================================
    // PRIVÉ
    // =========================================================================

    private function logRequest(
        ?User  $user,
        string $feature,
        int    $tokens,
        bool   $fromCache,
        float  $costUsd = 0,
        int    $responseTimeMs = 0
    ): void {
        AiRequestLog::create([
            'user_id'            => $user?->id,
            'feature'            => $feature,
            'model'              => 'claude-sonnet-4-6',
            'input_tokens'       => $tokens,
            'output_tokens'      => 0,
            'total_tokens'       => $tokens,
            'estimated_cost_usd' => $costUsd,
            'response_time_ms'   => $responseTimeMs,
            'success'            => true,
            'from_cache'         => $fromCache,
        ]);
    }
}
