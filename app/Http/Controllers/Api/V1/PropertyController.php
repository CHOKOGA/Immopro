<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\CreatePropertyRequest;
use App\Http\Requests\Property\SearchPropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Http\Requests\Property\UploadMediaRequest;
use App\Http\Resources\PropertyCollection;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\Property\MediaService;
use App\Services\Property\PropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Biens immobiliers (Module 2).
 * Expose le CRUD, le workflow d'états et la gestion des médias.
 */
class PropertyController extends Controller
{
    public function __construct(
        private readonly PropertyService $propertyService,
        private readonly MediaService    $mediaService,
    ) {}

    // =========================================================================
    // GET /api/v1/properties  — Recherche publique
    // =========================================================================

    /**
     * Recherche paginée de biens publiés avec filtres.
     *
     * @response 200 PropertyCollection
     */
    public function index(SearchPropertyRequest $request): JsonResponse
    {
        $properties = $this->propertyService->search(
            $request->validated(),
            $request->integer('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data'    => new PropertyCollection($properties),
        ]);
    }

    // =========================================================================
    // GET /api/v1/properties/{slug}  — Détail public
    // =========================================================================

    /**
     * Retourne le détail d'un bien publié.
     *
     * @response 200 PropertyResource
     */
    public function show(string $slug): JsonResponse
    {
        $property = Property::published()
            ->where('slug', $slug)
            ->with(['category', 'owner:id,first_name,last_name,avatar_url', 'media', 'statusHistories' => fn($q) => $q->latest()->take(5)])
            ->firstOrFail();

        // Enregistrer la vue (dédupliqué par session)
        $sessionId = session()->getId();
        if (! \App\Models\PropertyView::where('property_id', $property->id)->where('session_id', $sessionId)->whereDate('viewed_at', today())->exists()) {
            $property->views()->create([
                'user_id'    => auth()->id(),
                'session_id' => $sessionId,
                'ip_address' => request()->ip(),
                'viewed_at'  => now(),
            ]);
            $property->incrementViews();
        }

        return response()->json([
            'success' => true,
            'data'    => new PropertyResource($property),
        ]);
    }

    // =========================================================================
    // POST /api/v1/properties  — Création (propriétaire)
    // =========================================================================

    /**
     * Crée un nouveau bien en brouillon.
     *
     * @response 201 PropertyResource
     */
    public function store(CreatePropertyRequest $request): JsonResponse
    {
        $property = $this->propertyService->create(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Bien créé en brouillon.',
            'data'    => new PropertyResource($property),
        ], 201);
    }

    // =========================================================================
    // PUT /api/v1/properties/{id}  — Mise à jour
    // =========================================================================

    /**
     * Met à jour un bien (brouillon ou révision uniquement).
     *
     * @response 200 PropertyResource
     */
    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $updated = $this->propertyService->update($property, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Bien mis à jour.',
            'data'    => new PropertyResource($updated),
        ]);
    }

    // =========================================================================
    // DELETE /api/v1/properties/{id}  — Archivage
    // =========================================================================

    /**
     * Archive un bien (soft delete).
     *
     * @response 200 { message }
     */
    public function destroy(Request $request, Property $property): JsonResponse
    {
        $request->validate(['reason' => 'nullable|string|max:500']);

        $this->propertyService->archive($property, $request->user(), $request->input('reason', ''));

        return response()->json([
            'success' => true,
            'message' => 'Bien archivé avec succès.',
        ]);
    }

    // =========================================================================
    // WORKFLOW — Transitions d'état
    // =========================================================================

    /**
     * POST /api/v1/properties/{id}/submit
     * Soumet le bien à la validation juridique.
     */
    public function submit(Property $property): JsonResponse
    {
        $this->propertyService->submitForReview($property, auth()->user());

        return response()->json([
            'success' => true,
            'message' => 'Bien soumis pour validation. Réponse sous 24h.',
            'data'    => ['status' => $property->fresh()->status],
        ]);
    }

    /**
     * POST /api/v1/properties/{id}/approve
     * Approuve et publie le bien (conseiller juridique / admin).
     */
    public function approve(Request $request, Property $property): JsonResponse
    {
        $request->validate(['comment' => 'nullable|string|max:1000']);

        $this->authorize('approve', $property);
        $this->propertyService->approve($property, $request->user(), $request->input('comment'));

        return response()->json([
            'success' => true,
            'message' => 'Bien approuvé et publié automatiquement.',
            'data'    => ['status' => $property->fresh()->status],
        ]);
    }

    /**
     * POST /api/v1/properties/{id}/request-revision
     * Demande des corrections (conseiller juridique).
     */
    public function requestRevision(Request $request, Property $property): JsonResponse
    {
        $request->validate(['comment' => 'required|string|min:20|max:2000']);

        $this->authorize('review', $property);
        $this->propertyService->requestRevision($property, $request->user(), $request->input('comment'));

        return response()->json([
            'success' => true,
            'message' => 'Demande de révision envoyée au propriétaire.',
        ]);
    }

    // =========================================================================
    // MÉDIAS
    // =========================================================================

    /**
     * POST /api/v1/properties/{id}/media
     * Upload d'un fichier media (photo, vidéo, plan).
     */
    public function uploadMedia(UploadMediaRequest $request, Property $property): JsonResponse
    {
        $this->authorize('update', $property);

        $media = $this->mediaService->upload(
            $property,
            $request->file('file'),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Fichier uploadé avec succès.',
            'data'    => $media,
        ], 201);
    }

    /**
     * DELETE /api/v1/properties/{property}/media/{media}
     * Supprime un média d'un bien.
     */
    public function deleteMedia(Property $property, \App\Models\PropertyMedia $media): JsonResponse
    {
        $this->authorize('update', $property);

        abort_if($media->property_id !== $property->id, 404);

        $media->delete(); // soft delete → hook supprime le fichier S3 au forceDelete
        $property->decrement('media_count');

        return response()->json([
            'success' => true,
            'message' => 'Média supprimé.',
        ]);
    }

    /**
     * PUT /api/v1/properties/{id}/media/reorder
     * Réordonne les médias par drag & drop.
     */
    public function reorderMedia(Request $request, Property $property): JsonResponse
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'uuid']);
        $this->authorize('update', $property);

        $this->mediaService->reorder($property, $request->input('ids'));

        return response()->json(['success' => true, 'message' => 'Ordre mis à jour.']);
    }

    // =========================================================================
    // FAVORIS & STATISTIQUES PROPRIÉTAIRE
    // =========================================================================

    /**
     * POST /api/v1/properties/{id}/favorite — Ajouter/retirer des favoris.
     */
    public function toggleFavorite(Property $property): JsonResponse
    {
        $user    = auth()->user();
        $exists  = $property->favorites()->where('user_id', $user->id)->exists();

        if ($exists) {
            $property->favorites()->where('user_id', $user->id)->delete();
            $property->decrement('favorites_count');
            $favorited = false;
        } else {
            $property->favorites()->create(['user_id' => $user->id]);
            $property->increment('favorites_count');
            $favorited = true;
        }

        return response()->json([
            'success'   => true,
            'favorited' => $favorited,
            'count'     => $property->fresh()->favorites_count,
        ]);
    }

    /**
     * GET /api/v1/owner/properties/stats — Statistiques du propriétaire.
     */
    public function ownerStats(): JsonResponse
    {
        $stats = $this->propertyService->ownerStats(auth()->user());

        return response()->json(['success' => true, 'data' => $stats]);
    }
}
