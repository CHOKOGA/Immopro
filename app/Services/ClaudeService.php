<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service Claude — Wrapper unifié pour l'API Anthropic.
 * Centralise les appels à Claude pour les trois fonctionnalités IA :
 * - Estimation de prix (analyse de marché)
 * - Génération de descriptions immobilières
 * - Détection d'anomalies documentaires
 *
 * Respecte la contrainte : aucun secret dans le code (clé via .env).
 */
class ClaudeService
{
    private const MODEL      = 'claude-sonnet-4-6';
    private const API_URL    = 'https://api.anthropic.com/v1/messages';
    private const API_VERSION= '2023-06-01';
    private const MAX_RETRIES= 3;

    public function __construct(
        private readonly string $apiKey = '',
    ) {
        // Clé lue depuis .env uniquement — jamais hardcodée
        $this->apiKey = $apiKey ?: config('services.anthropic.api_key', '');
    }

    // =========================================================================
    // MÉTHODE PRINCIPALE
    // =========================================================================

    /**
     * Envoie un message à Claude et retourne le texte de réponse.
     *
     * @param string      $systemPrompt Contexte système (rôle + instructions)
     * @param string      $userMessage  Message utilisateur
     * @param int         $maxTokens    Nombre max de tokens en sortie
     * @param bool        $jsonMode     Si true, force une réponse JSON pure
     * @throws \RuntimeException       Si l'API échoue après MAX_RETRIES tentatives
     */
    public function ask(
        string $systemPrompt,
        string $userMessage,
        int    $maxTokens = 1500,
        bool   $jsonMode  = false
    ): string {
        $body = [
            'model'      => self::MODEL,
            'max_tokens' => $maxTokens,
            'system'     => $systemPrompt . ($jsonMode ? "\n\nRéponds UNIQUEMENT en JSON valide, sans markdown ni backticks." : ''),
            'messages'   => [
                ['role' => 'user', 'content' => $userMessage],
            ],
        ];

        $lastError = null;

        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                $response = Http::timeout(30)
                    ->withHeaders([
                        'x-api-key'         => $this->apiKey,
                        'anthropic-version' => self::API_VERSION,
                        'content-type'      => 'application/json',
                    ])
                    ->post(self::API_URL, $body);

                if ($response->successful()) {
                    $text = $response->json('content.0.text') ?? '';
                    return $jsonMode ? $this->extractJson($text) : trim($text);
                }

                $status    = $response->status();
                $lastError = "HTTP {$status}: " . ($response->json('error.message') ?? 'Erreur inconnue');

                // Pas de retry pour les erreurs 4xx (sauf 429)
                if ($status !== 429 && $status < 500) break;

                // Backoff exponentiel pour les erreurs 429/5xx
                sleep(pow(2, $attempt));

            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                $lastError = 'Connexion impossible : ' . $e->getMessage();
                if ($attempt < self::MAX_RETRIES) sleep(pow(2, $attempt));
            }
        }

        Log::error("Claude API échec après " . self::MAX_RETRIES . " tentatives : {$lastError}");
        throw new \RuntimeException("Service IA temporairement indisponible. Réessayez dans quelques instants.");
    }

    /**
     * Variante qui retourne un tableau PHP (JSON décodé).
     *
     * @throws \RuntimeException|\JsonException
     */
    public function askJson(string $systemPrompt, string $userMessage, int $maxTokens = 1500): array
    {
        $raw = $this->ask($systemPrompt, $userMessage, $maxTokens, jsonMode: true);
        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }

    // =========================================================================
    // MÉTHODES MÉTIER
    // =========================================================================

    /**
     * Analyse le marché immobilier pour une zone et retourne une estimation de prix.
     */
    public function estimatePrice(array $propertyData, array $comparables): array
    {
        $system = <<<PROMPT
        Tu es un expert en évaluation immobilière africaine, spécialisé sur les marchés
        du Cameroun, de la Côte d'Ivoire et du Sénégal. Tu analyses les données de marché
        et fournis des estimations de prix précises avec une explication pédagogique.
        Toutes les valeurs monétaires sont en XAF (Franc CFA).
        PROMPT;

        $comparablesText = collect($comparables)->map(fn($c, $i) =>
            "Comparable #{$i}: {$c['title']} — {$c['city']}, {$c['surface_area']}m², " .
            "{$c['rooms']} pièces, prix: " . number_format($c['price'], 0, ',', ' ') . " XAF " .
            "(publié le {$c['published_at']})"
        )->implode("\n");

        $user = <<<MSG
        Estime le prix de ce bien immobilier en te basant sur les comparables fournis.

        **Bien à estimer :**
        - Type : {$propertyData['listing_type']} ({$propertyData['category']})
        - Ville : {$propertyData['city']}, {$propertyData['district']}
        - Surface : {$propertyData['surface_area']} m²
        - Pièces : {$propertyData['rooms']}, chambres : {$propertyData['bedrooms']}
        - Équipements : {$propertyData['amenities']}

        **Biens comparables récents ({$comparables->count()} résultats) :**
        {$comparablesText}

        Réponds avec ce JSON exact :
        {
          "estimated_price": <nombre entier en XAF>,
          "price_low": <fourchette basse>,
          "price_high": <fourchette haute>,
          "price_per_sqm": <prix au m²>,
          "confidence_score": <0.0 à 1.0>,
          "factors": [
            {"factor": "description", "impact": "positif|négatif|neutre", "detail": "explication"}
          ],
          "explanation": "Explication en 2-3 phrases pour le propriétaire",
          "market_trend": "haussier|stable|baissier"
        }
        MSG;

        return $this->askJson($system, $user, 2000);
    }

    /**
     * Génère une description marketing professionnelle pour un bien.
     */
    public function generateDescription(array $propertyData, string $tone = 'professional', string $locale = 'fr'): string
    {
        $toneInstructions = match ($tone) {
            'luxury'    => 'Utilise un vocabulaire haut de gamme, sophistiqué. Mets en valeur le prestige et l\'exclusivité.',
            'friendly'  => 'Utilise un ton chaleureux, accessible et enthousiaste. Parle directement à l\'acheteur.',
            default     => 'Utilise un ton professionnel, factuel et convaincant. Reste sobre et précis.',
        };

        $lang = $locale === 'en' ? 'English' : 'French';

        $system = <<<PROMPT
        Tu es un expert en rédaction d'annonces immobilières pour le marché africain francophone.
        {$toneInstructions}
        Rédige uniquement en {$lang}. Entre 150 et 250 mots. Ne mentionne jamais le prix.
        Commence directement par la description sans titre ni introduction.
        PROMPT;

        $amenitiesList = is_array($propertyData['amenities'])
            ? implode(', ', $propertyData['amenities'])
            : ($propertyData['amenities'] ?? 'Aucun');

        $user = <<<MSG
        Rédige une description marketing pour ce bien immobilier :

        Titre : {$propertyData['title']}
        Type : {$propertyData['listing_type']} — {$propertyData['category']}
        Localisation : {$propertyData['address']}, {$propertyData['city']}
        Surface : {$propertyData['surface_area']} m²
        Pièces : {$propertyData['rooms']} (dont {$propertyData['bedrooms']} chambres, {$propertyData['bathrooms']} sdb)
        Étage : {$propertyData['floor_number']} / {$propertyData['total_floors']}
        Équipements : {$amenitiesList}
        Particularités : {$propertyData['features']}
        MSG;

        return $this->ask($system, $user, 600);
    }

    /**
     * Analyse un document immobilier pour détecter des anomalies potentielles.
     * Reçoit le texte extrait du document (OCR ou metadata).
     */
    public function analyzeDocumentAnomaly(
        string $documentText,
        string $documentType,
        array  $propertyContext
    ): array {
        $system = <<<PROMPT
        Tu es un expert en conformité juridique immobilière africaine.
        Tu analyses des documents immobiliers pour détecter des incohérences,
        des signes de falsification, ou des informations manquantes critiques.
        Sois précis et conservateur dans tes conclusions : ne signale que ce qui
        est clairement problématique ou très suspect.
        PROMPT;

        $user = <<<MSG
        Analyse ce document de type "{$documentType}" pour détecter d'éventuelles anomalies.

        **Contexte du bien :**
        - Titre : {$propertyContext['title']}
        - Localisation : {$propertyContext['city']}, {$propertyContext['country_code']}
        - Type de transaction : {$propertyContext['listing_type']}
        - Prix déclaré : {$propertyContext['price']} XAF

        **Texte extrait du document :**
        {$documentText}

        Réponds avec ce JSON exact :
        {
          "anomaly_detected": true|false,
          "severity": "low|medium|high|critical",
          "confidence": 0.0 à 1.0,
          "anomaly_type": "description courte ou null",
          "description": "Explication de l'anomalie détectée ou null",
          "evidence": ["élément 1", "élément 2"],
          "suggested_actions": ["action 1", "action 2"],
          "is_likely_falsified": true|false
        }
        MSG;

        return $this->askJson($system, $user, 1500);
    }

    /**
     * Génère des recommandations textuelles pour améliorer une annonce.
     */
    public function suggestImprovements(array $propertyData, array $analytics): string
    {
        $system = "Tu es un consultant en marketing immobilier africain. " .
                  "Tu fournis des conseils concrets, actionnables et adaptés au marché local.";

        $user = <<<MSG
        Voici une annonce immobilière et ses statistiques. Suggère 3 à 5 améliorations concrètes
        pour augmenter son attractivité et son taux de conversion.

        **Annonce :** {$propertyData['title']} — {$propertyData['city']}
        **Prix :** {$propertyData['price']} XAF
        **Vues :** {$analytics['views_30d']} (30 jours)
        **Taux de conversion :** {$analytics['conversion_rate']}%
        **Favoris :** {$analytics['favorites_count']}
        **Photos :** {$analytics['photos_count']}
        **Description :** {$analytics['description_length']} caractères

        Commence directement par les suggestions, numérotées de 1 à N.
        MSG;

        return $this->ask($system, $user, 800);
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Extrait le JSON valide d'une réponse qui pourrait contenir du texte parasite.
     */
    private function extractJson(string $text): string
    {
        // Supprimer les backticks markdown si présents
        $text = preg_replace('/```(?:json)?\n?/', '', $text);
        $text = trim($text);

        // Trouver le premier { ou [ et le dernier } ou ]
        $start = min(
            ($pos = strpos($text, '{')) !== false ? $pos : PHP_INT_MAX,
            ($pos = strpos($text, '[')) !== false ? $pos : PHP_INT_MAX
        );

        if ($start === PHP_INT_MAX) return $text;

        $end = max(
            ($pos = strrpos($text, '}')) !== false ? $pos : 0,
            ($pos = strrpos($text, ']')) !== false ? $pos : 0
        );

        return substr($text, $start, $end - $start + 1);
    }
}
