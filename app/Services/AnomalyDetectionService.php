<?php

namespace App\Services\Ai;

use App\Models\AiAnomaly;
use App\Models\AiDocumentAnalysis;
use App\Models\Property;
use App\Models\PropertyDocument;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Service IA — Détection d'anomalies.
 *
 * Analyse les prix, comportements utilisateurs et cohérence des données
 * pour détecter : manipulation de prix, listings dupliqués, activités suspectes.
 */
class AnomalyDetectionService
{
    private const MODEL      = 'claude-sonnet-4-20250514';
    private const MAX_TOKENS = 1500;
    private const API_URL    = 'https://api.anthropic.com/v1/messages';

    /**
     * Analyse un bien pour détecter des anomalies de prix ou de données.
     */
    public function analyzeProperty(Property $property): ?AiAnomaly
    {
        $signals = $this->collectPropertySignals($property);

        // Court-circuit : si tous les signaux sont normaux, pas d'appel API
        if ($signals['risk_indicators'] === 0) {
            return null;
        }

        return $this->callClaudeForAnomaly($property, $signals);
    }

    /**
     * Analyse un utilisateur pour détecter des comportements suspects.
     */
    public function analyzeUserBehavior(User $user): ?AiAnomaly
    {
        $signals = $this->collectUserSignals($user);

        if ($signals['risk_score'] < 30) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.api_key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(20)->post(self::API_URL, [
                'model'      => self::MODEL,
                'max_tokens' => self::MAX_TOKENS,
                'messages'   => [[
                    'role'    => 'user',
                    'content' => $this->buildUserBehaviorPrompt($user, $signals),
                ]],
            ]);

            $content = $response->json('content.0.text');
            $jsonStr = preg_replace('/```json\s*|\s*```/', '', $content);
            $result  = json_decode(trim($jsonStr), true);

            if (! isset($result['is_anomaly']) || ! $result['is_anomaly']) {
                return null;
            }

            return AiAnomaly::create([
                'user_id'      => $user->id,
                'anomaly_type' => $result['anomaly_type'] ?? 'suspicious_activity',
                'severity'     => $result['severity'] ?? 'medium',
                'risk_score'   => $result['risk_score'] ?? $signals['risk_score'],
                'description'  => $result['description'] ?? 'Activité suspecte détectée.',
                'evidence'     => $signals,
                'ai_reasoning' => $result['reasoning'] ?? [],
                'model_used'   => self::MODEL,
            ]);

        } catch (\Throwable $e) {
            Log::error("AnomalyDetectionService (user): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Détecte les annonces dupliquées (même bien soumis plusieurs fois).
     */
    public function detectDuplicateListings(Property $property): ?AiAnomaly
    {
        // Recherche de doublons potentiels par similarité textuelle + localisation
        $potentialDuplicates = Property::where('owner_id', $property->owner_id)
            ->where('id', '!=', $property->id)
            ->where('city', $property->city)
            ->where('listing_type', $property->listing_type)
            ->whereBetween('price', [$property->price * 0.85, $property->price * 1.15])
            ->when($property->surface_area, fn($q) =>
                $q->whereBetween('surface_area', [
                    $property->surface_area * 0.9,
                    $property->surface_area * 1.1,
                ])
            )
            ->get(['id', 'title', 'address', 'created_at']);

        if ($potentialDuplicates->isEmpty()) {
            return null;
        }

        return AiAnomaly::create([
            'property_id'  => $property->id,
            'anomaly_type' => 'duplicate_listing',
            'severity'     => 'medium',
            'risk_score'   => 65,
            'description'  => "Annonce potentiellement dupliquée détectée. {$potentialDuplicates->count()} bien(s) similaire(s) trouvé(s) pour le même propriétaire.",
            'evidence'     => $potentialDuplicates->toArray(),
            'ai_reasoning' => ['method' => 'statistical_similarity', 'threshold' => '±15%'],
            'model_used'   => 'statistical',
        ]);
    }

    // ── Méthodes privées ──────────────────────────────────────────────────

    private function collectPropertySignals(Property $property): array
    {
        // Prix vs marché
        $avgMarketPrice = Property::published()
            ->where('city', $property->city)
            ->where('category_id', $property->category_id)
            ->where('listing_type', $property->listing_type)
            ->where('id', '!=', $property->id)
            ->avg('price');

        $priceDeviation = $avgMarketPrice > 0
            ? abs(($property->price - $avgMarketPrice) / $avgMarketPrice * 100)
            : 0;

        $riskIndicators = 0;
        $signals        = [];

        // Prix anormalement bas ou élevé (> 50% d'écart)
        if ($priceDeviation > 50) {
            $riskIndicators++;
            $direction = $property->price < $avgMarketPrice ? 'sous-évalué' : 'sur-évalué';
            $signals['price_deviation'] = [
                'pct'       => round($priceDeviation, 1),
                'direction' => $direction,
                'market_avg'=> round($avgMarketPrice),
            ];
        }

        // Incohérence surface/chambres
        if ($property->surface_area && $property->bedrooms) {
            $sqmPerRoom = $property->surface_area / max(1, $property->bedrooms);
            if ($sqmPerRoom < 5 || $sqmPerRoom > 150) {
                $riskIndicators++;
                $signals['surface_room_inconsistency'] = ['sqm_per_room' => round($sqmPerRoom, 1)];
            }
        }

        // Titre/description trop court ou vague
        if (strlen($property->description) < 50) {
            $riskIndicators++;
            $signals['thin_content'] = true;
        }

        return [
            'risk_indicators'  => $riskIndicators,
            'price_deviation'  => round($priceDeviation, 1),
            'market_avg_price' => round($avgMarketPrice ?? 0),
            'specific_signals' => $signals,
        ];
    }

    private function collectUserSignals(User $user): array
    {
        $riskScore = 0;

        // Trop de réservations actives simultanées
        $activeReservations = \App\Models\Reservation::active()->where('buyer_id', $user->id)->count();
        if ($activeReservations >= 3) {
            $riskScore += 30;
        }

        // Compte très récent avec activité intense
        $accountAgeDays = $user->created_at->diffInDays(now());
        $actionsCount   = \App\Models\PropertyView::where('user_id', $user->id)
                                ->where('viewed_at', '>=', now()->subDay())->count();
        if ($accountAgeDays < 3 && $actionsCount > 50) {
            $riskScore += 40;
        }

        // Plusieurs tentatives de paiement échouées récentes
        $failedPayments = \App\Models\PaymentTransaction::where('payer_id', $user->id)
            ->where('status', 'failed')
            ->where('failed_at', '>=', now()->subHours(24))
            ->count();
        if ($failedPayments >= 3) {
            $riskScore += 25;
        }

        return [
            'risk_score'          => $riskScore,
            'active_reservations' => $activeReservations,
            'account_age_days'    => $accountAgeDays,
            'actions_24h'         => $actionsCount,
            'failed_payments_24h' => $failedPayments,
        ];
    }

    private function callClaudeForAnomaly(Property $property, array $signals): ?AiAnomaly
    {
        try {
            $response = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.api_key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(20)->post(self::API_URL, [
                'model'      => self::MODEL,
                'max_tokens' => self::MAX_TOKENS,
                'messages'   => [[
                    'role'    => 'user',
                    'content' => $this->buildPropertyAnomalyPrompt($property, $signals),
                ]],
            ]);

            $content = $response->json('content.0.text');
            $jsonStr = preg_replace('/```json\s*|\s*```/', '', $content);
            $result  = json_decode(trim($jsonStr), true);

            if (! isset($result['is_anomaly']) || ! $result['is_anomaly']) {
                return null;
            }

            return AiAnomaly::create([
                'property_id'  => $property->id,
                'anomaly_type' => $result['anomaly_type'],
                'severity'     => $result['severity'],
                'risk_score'   => $result['risk_score'],
                'description'  => $result['description'],
                'evidence'     => $signals,
                'ai_reasoning' => $result['reasoning'] ?? [],
                'model_used'   => self::MODEL,
            ]);

        } catch (\Throwable $e) {
            Log::error("AnomalyDetectionService (property): " . $e->getMessage());
            return null;
        }
    }

    private function buildPropertyAnomalyPrompt(Property $property, array $signals): string
    {
        return <<<PROMPT
Analyse ce bien immobilier pour détecter d'éventuelles anomalies.

## Bien
- Ville: {$property->city} | Prix: {$property->formatted_price}
- Surface: {$property->surface_area}m² | Chambres: {$property->bedrooms}
- Type: {$property->listing_type}

## Signaux détectés
{$this->formatSignals($signals)}

Réponds UNIQUEMENT avec JSON :
{
  "is_anomaly": true|false,
  "anomaly_type": "price_manipulation|data_inconsistency|duplicate_listing",
  "severity": "low|medium|high|critical",
  "risk_score": 0-100,
  "description": "description courte",
  "reasoning": ["raison 1", "raison 2"]
}
PROMPT;
    }

    private function buildUserBehaviorPrompt(User $user, array $signals): string
    {
        return <<<PROMPT
Analyse ce profil utilisateur pour détecter des comportements suspects.
Signaux: {$this->formatSignals($signals)}

Réponds UNIQUEMENT avec JSON :
{
  "is_anomaly": true|false,
  "anomaly_type": "suspicious_activity",
  "severity": "low|medium|high|critical",
  "risk_score": 0-100,
  "description": "description",
  "reasoning": ["raison"]
}
PROMPT;
    }

    private function formatSignals(array $signals): string
    {
        return collect($signals)->map(fn($v, $k) =>
            "- {$k}: " . (is_array($v) ? json_encode($v) : $v)
        )->implode("\n");
    }
}


/**
 * Service IA — Analyse documentaire avec Claude Vision.
 *
 * Analyse les PDFs et images de documents immobiliers pour :
 * - Vérifier l'authenticité apparente
 * - Extraire les données clés (dates, numéros, parties)
 * - Détecter les signaux d'alerte (corrections, incohérences)
 * - Vérifier la cohérence avec le type déclaré
 */
class DocumentAnalysisAiService
{
    private const MODEL      = 'claude-sonnet-4-20250514';
    private const MAX_TOKENS = 2000;
    private const API_URL    = 'https://api.anthropic.com/v1/messages';

    /**
     * Analyse un document immobilier avec Claude Vision.
     */
    public function analyze(PropertyDocument $document): AiDocumentAnalysis
    {
        // Vérifier si une analyse récente existe (< 7 jours)
        $existing = AiDocumentAnalysis::where('document_id', $document->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->first();

        if ($existing) {
            return $existing;
        }

        // Récupérer le contenu du fichier depuis S3
        $fileContent = Storage::disk($document->disk)->get($document->path);
        $base64      = base64_encode($fileContent);
        $mimeType    = $document->mime_type;

        $result = $this->callClaudeVision($document, $base64, $mimeType);

        return AiDocumentAnalysis::create([
            'document_id'            => $document->id,
            'property_id'            => $document->property_id,
            'is_authentic'           => $result['is_authentic'],
            'authenticity_score'     => $result['authenticity_score'],
            'extracted_data'         => $result['extracted_data'],
            'red_flags'              => $result['red_flags'],
            'missing_fields'         => $result['missing_fields'],
            'ai_summary'             => $result['summary'],
            'document_type_detected' => $result['document_type_detected'],
            'matches_declared_type'  => $result['matches_declared_type'],
            'model_used'             => self::MODEL,
            'tokens_used'            => $result['tokens_used'] ?? null,
        ]);
    }

    /**
     * Appelle Claude avec le document en base64 (Vision).
     */
    private function callClaudeVision(
        PropertyDocument $document,
        string           $base64,
        string           $mimeType
    ): array {
        $isPdf = $mimeType === 'application/pdf';

        // Pour les PDFs > 5Mo, analyser uniquement les métadonnées textuelles
        if ($isPdf && $document->size_bytes > 5_242_880) {
            return $this->analyzeWithTextOnly($document);
        }

        try {
            $contentBlock = $isPdf ? [
                'type'   => 'document',
                'source' => ['type' => 'base64', 'media_type' => $mimeType, 'data' => $base64],
            ] : [
                'type'   => 'image',
                'source' => ['type' => 'base64', 'media_type' => $mimeType, 'data' => $base64],
            ];

            $response = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.api_key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(45)->post(self::API_URL, [
                'model'      => self::MODEL,
                'max_tokens' => self::MAX_TOKENS,
                'system'     => $this->getDocumentAnalysisSystemPrompt(),
                'messages'   => [[
                    'role'    => 'user',
                    'content' => [
                        $contentBlock,
                        [
                            'type' => 'text',
                            'text' => $this->buildDocumentPrompt($document),
                        ],
                    ],
                ]],
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException("Claude API error: " . $response->status());
            }

            $content    = $response->json('content.0.text');
            $tokensUsed = $response->json('usage.input_tokens', 0) + $response->json('usage.output_tokens', 0);
            $jsonStr    = preg_replace('/```json\s*|\s*```/', '', $content);
            $result     = json_decode(trim($jsonStr), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException("JSON parse error");
            }

            $result['tokens_used'] = $tokensUsed;
            return $result;

        } catch (\Throwable $e) {
            Log::error("DocumentAnalysisAiService: " . $e->getMessage());
            return $this->generateFallbackAnalysis($document);
        }
    }

    private function buildDocumentPrompt(PropertyDocument $document): string
    {
        $typeDeclare = $document->documentType?->label ?? 'inconnu';
        return <<<PROMPT
Analyse ce document immobilier déclaré comme "{$typeDeclare}".

Réponds UNIQUEMENT avec ce JSON valide :
{
  "is_authentic": true|false|null,
  "authenticity_score": 0-100,
  "document_type_detected": "type détecté",
  "matches_declared_type": true|false,
  "extracted_data": {
    "document_number": "...",
    "issue_date": "...",
    "expiry_date": "...",
    "issuing_authority": "...",
    "parties": ["..."],
    "property_address": "...",
    "surface_area": "..."
  },
  "red_flags": ["signal 1", "signal 2"],
  "missing_fields": ["champ manquant"],
  "summary": "résumé de l'analyse en français"
}
PROMPT;
    }

    private function getDocumentAnalysisSystemPrompt(): string
    {
        return <<<SYSTEM
Tu es un expert en analyse de documents immobiliers africains (Cameroun, Côte d'Ivoire, Sénégal, etc.).
Tu analyses des titres fonciers, certificats de propriété, CNI, permis de construire.

RÈGLES :
- Réponds UNIQUEMENT avec le JSON demandé
- is_authentic = null si impossible de déterminer (image floue, document partiel)
- Signale TOUT ce qui semble anormal : corrections manuscrites, dates incohérentes,
  cachets suspects, polices de caractères mélangées, numéros de série malformés
- Extrais uniquement les données clairement lisibles, ne devine pas
- Sois prudent : un score < 60 doit avoir au moins un red_flag
SYSTEM;
    }

    private function analyzeWithTextOnly(PropertyDocument $document): array
    {
        return [
            'is_authentic'           => null,
            'authenticity_score'     => 50,
            'document_type_detected' => $document->documentType?->label ?? 'inconnu',
            'matches_declared_type'  => true,
            'extracted_data'         => [],
            'red_flags'              => [],
            'missing_fields'         => [],
            'summary'                => 'Fichier trop volumineux pour analyse visuelle. Vérification manuelle recommandée.',
            'tokens_used'            => 0,
        ];
    }

    private function generateFallbackAnalysis(PropertyDocument $document): array
    {
        return [
            'is_authentic'           => null,
            'authenticity_score'     => 50,
            'document_type_detected' => $document->documentType?->label ?? 'inconnu',
            'matches_declared_type'  => true,
            'extracted_data'         => [],
            'red_flags'              => [],
            'missing_fields'         => [],
            'summary'                => 'Analyse IA temporairement indisponible. Examen manuel requis.',
            'tokens_used'            => 0,
        ];
    }
}
