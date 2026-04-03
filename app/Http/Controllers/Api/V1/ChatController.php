<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Ai\ClaudeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * ChatController - API pour les interactions avec Claude
 * Permet aux utilisateurs de chatter avec Claude directement depuis l'interface
 */
class ChatController extends Controller
{
    private $claudeService;
    
    public function __construct()
    {
        $this->claudeService = new \App\Services\Ai\ClaudeService();
    }

    /**
     * Chat complet avec contexte utilisateur
     */
    public function chat(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'message' => 'required|string|max:2000',
                'context' => 'nullable|array',
                'topic'   => 'nullable|string|in:general,price,description,legal'
            ]);

            $user = $request->user();
            $systemPrompt = $this->buildSystemPrompt($user, $validated['topic'] ?? 'general');
            
            // Ajouter le contexte si fourni
            $userMessage = $validated['message'];
            if (!empty($validated['context'])) {
                $userMessage .= "\n\nContexte: " . json_encode($validated['context'], JSON_PRETTY_PRINT);
            }

            $response = $this->claudeService->ask($systemPrompt, $userMessage, 1500);

            return response()->json([
                'success' => true,
                'response' => $response,
                'timestamp' => now()->toISOString(),
                'topic' => $validated['topic'] ?? 'general'
            ]);

        } catch (\Exception $e) {
            Log::error('Chat API error', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()?->id,
                'message' => $request->input('message')
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Service temporairement indisponible',
                'message' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Réponse rapide pour questions simples
     */
    public function quickAnswer(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'question' => 'required|string|max:500',
                'topic'    => 'nullable|string|in:price,general,location,features'
            ]);

            $systemPrompt = $this->buildQuickPrompt($validated['topic'] ?? 'general');
            $response = $this->claudeService->ask($systemPrompt, $validated['question'], 800);

            return response()->json([
                'success' => true,
                'answer' => $response,
                'topic' => $validated['topic'] ?? 'general'
            ]);

        } catch (\Exception $e) {
            Log::error('Quick answer error', [
                'error' => $e->getMessage(),
                'question' => $request->input('question')
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Service indisponible'
            ], 500);
        }
    }

    /**
     * Construit le prompt système selon le contexte utilisateur et le topic
     */
    private function buildSystemPrompt($user, string $topic): string
    {
        $basePrompt = "Tu es un assistant IA pour ImmoPro237, plateforme immobilière africaine. ";
        
        if ($user) {
            $basePrompt .= "Tu dialogues avec {$user->name} ({$user->role}). ";
        }

        return match ($topic) {
            'price' => $basePrompt . "Tu es un expert en évaluation immobilière. Fournis des estimations de prix précises pour le marché camerounais. Toutes les valeurs en XAF.",
            'description' => $basePrompt . "Tu es un expert en rédaction d'annonces immobilières. Aide à créer des descriptions attractives et professionnelles.",
            'legal' => $basePrompt . "Tu es un conseiller juridique immobilier. Fournis des informations sur les aspects légaux de l'immobilier au Cameroun.",
            default => $basePrompt . "Aide les utilisateurs avec toutes questions concernant l'immobilier, les propriétés, et la plateforme ImmoPro237."
        };
    }

    /**
     * Prompt simplifié pour réponses rapides
     */
    private function buildQuickPrompt(string $topic): string
    {
        return match ($topic) {
            'price' => "Expert immobilier camerounais. Donne une estimation rapide de prix en XAF. Sois concis.",
            'location' => "Expert des quartiers camerounais. Donne des infos sur les localisations. Sois concis.",
            'features' => "Expert en caractéristiques immobilières. Explique les équipements et services. Sois concis.",
            default => "Assistant ImmoPro237. Réponds aux questions immobilières de manière simple et directe."
        };
    }
}
