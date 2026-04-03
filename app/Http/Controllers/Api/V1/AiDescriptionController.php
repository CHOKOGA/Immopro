<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDescription;
use App\Models\Property;
use App\Services\Ai\DescriptionGeneratorService;
use App\Services\Ai\UserBehaviorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Descriptions IA et tracking comportemental (Module 8).
 * Complète AiController avec les endpoints de génération de descriptions
 * et d'enregistrement des interactions utilisateur.
 */
class AiDescriptionController extends Controller
{
    public function __construct(
        private readonly DescriptionGeneratorService $descriptionService,
        private readonly UserBehaviorService         $behaviorService,
    ) {}

    // =========================================================================
    // POST /api/v1/properties/{property}/ai/description
    // =========================================================================

    /**
     * Génère une description marketing IA pour un bien.
     * Mise en cache 30 jours — ne facture qu'un appel par mois.
     *
     * @response 201 { data: { description_fr, description_en, tone, is_approved } }
     */
    public function generate(Request $request, Property $property): JsonResponse
    {
        $user = auth()->user();

        if ($property->owner_id !== $user->id && ! $user->hasRole('admin')) {
            abort(403, 'Accès réservé au propriétaire.');
        }

        $request->validate([
            'tone'   => 'sometimes|in:auto,professional,friendly,luxury',
            'locale' => 'sometimes|in:fr,en',
        ]);

        $description = $this->descriptionService->generate(
            $property,
            $request->input('tone', 'auto'),
            $request->input('locale', 'fr')
        );

        return response()->json([
            'success' => true,
            'data'    => [
                'id'             => $description->id,
                'description_fr' => $description->description_fr,
                'description_en' => $description->description_en,
                'tone'           => $description->tone,
                'is_approved'    => $description->is_approved,
                'model_used'     => $description->model_used,
            ],
        ], 201);
    }

    // =========================================================================
    // POST /api/v1/properties/{property}/ai/description/approve
    // =========================================================================

    /**
     * Approuve une description IA générée (propriétaire uniquement).
     * La description approuvée peut être utilisée comme description officielle.
     *
     * @response 200 { message }
     */
    public function approve(Request $request, Property $property): JsonResponse
    {
        $user = auth()->user();

        if ($property->owner_id !== $user->id && ! $user->hasRole('admin')) {
            abort(403);
        }

        $description = AiGeneratedDescription::where('property_id', $property->id)->firstOrFail();
        $description->update(['is_approved' => true, 'quality_score' => $request->float('quality_score', 0.8)]);

        // Option : remplacer automatiquement la description du bien
        if ($request->boolean('apply_to_property', false)) {
            $property->update(['description' => $description->description_fr]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Description IA approuvée.',
        ]);
    }

    // =========================================================================
    // GET /api/v1/properties/{property}/ai/improvements
    // =========================================================================

    /**
     * Suggestions d'amélioration de l'annonce basées sur les analytics.
     *
     * @response 200 { data: { suggestions: string } }
     */
    public function improvements(Property $property): JsonResponse
    {
        $user = auth()->user();

        if ($property->owner_id !== $user->id && ! $user->hasRole('admin')) {
            abort(403);
        }

        $suggestions = $this->descriptionService->suggestImprovements($property);

        return response()->json([
            'success' => true,
            'data'    => ['suggestions' => $suggestions],
        ]);
    }

    // =========================================================================
    // POST /api/v1/ai/track-interaction
    // =========================================================================

    /**
     * Enregistre une interaction utilisateur pour alimenter les recommandations.
     * Appelé en arrière-plan (fire-and-forget côté frontend).
     *
     * @response 204 No content
     */
    public function trackInteraction(Request $request): \Illuminate\Http\Response
    {
        $request->validate([
            'property_id'      => 'required|uuid|exists:properties,id',
            'type'             => 'required|in:view,long_view,favorite,unfavorite,contact,visit_request,share,price_check',
            'duration_seconds' => 'sometimes|integer|min:0|max:3600',
        ]);

        $user = auth()->user();

        // Appel asynchrone pour ne pas bloquer la réponse principale
        dispatch(function () use ($user, $request) {
            $property = \App\Models\Property::find($request->input('property_id'));
            if ($property) {
                app(UserBehaviorService::class)->track(
                    $user,
                    $property,
                    $request->input('type'),
                    ['duration_seconds' => $request->input('duration_seconds')]
                );
            }
        })->afterResponse();

        return response()->noContent();
    }

    // =========================================================================
    // GET /api/v1/ai/user-profile
    // =========================================================================

    /**
     * Retourne le profil de préférences IA de l'utilisateur connecté.
     * Utilisé pour personnaliser l'interface.
     *
     * @response 200 { data: UserProfile }
     */
    public function userProfile(): JsonResponse
    {
        $profile = $this->behaviorService->buildUserProfile(auth()->user());

        return response()->json([
            'success' => true,
            'data'    => $profile,
        ]);
    }
}
