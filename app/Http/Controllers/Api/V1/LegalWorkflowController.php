<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LegalReviewQueue;
use App\Models\Property;
use App\Services\Legal\LegalWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Workflow Juridique (Module 4).
 * Soumission, assignation, avis structuré, SLA et métriques.
 */
class LegalWorkflowController extends Controller
{
    public function __construct(
        private readonly LegalWorkflowService $workflowService,
    ) {}

    // =========================================================================
    // POST /api/v1/properties/{property}/submit-review
    // =========================================================================

    /**
     * Soumet un bien à la file de validation juridique.
     *
     * @response 201 { data: LegalReviewQueue }
     */
    public function submit(Property $property): JsonResponse
    {
        $review = $this->workflowService->submitForReview($property, auth()->user());

        return response()->json([
            'success' => true,
            'message' => 'Dossier soumis. Un conseiller juridique vous répondra sous 24h.',
            'data'    => [
                'review_id'    => $review->id,
                'sla_deadline' => $review->sla_deadline->toIso8601String(),
                'review_round' => $review->review_round,
                'status'       => $review->status,
            ],
        ], 201);
    }

    // =========================================================================
    // GET /api/v1/legal/queue
    // =========================================================================

    /**
     * Retourne la file de validation avec statistiques (admin + legal).
     *
     * @response 200 { data: { reviews, stats } }
     */
    public function queue(Request $request): JsonResponse
    {
        $request->validate([
            'status'       => 'sometimes|in:queued,assigned,in_review,completed',
            'sla_breached' => 'sometimes|boolean',
        ]);

        $result = $this->workflowService->getQueue(auth()->user(), $request->validated());

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }

    // =========================================================================
    // POST /api/v1/legal/reviews/{review}/assign
    // =========================================================================

    /**
     * Assigne manuellement un dossier à un conseiller (admin uniquement).
     *
     * @response 200 { message }
     */
    public function assign(Request $request, LegalReviewQueue $review): JsonResponse
    {
        $request->validate([
            'reviewer_id' => 'required|uuid|exists:users,id',
        ]);

        $reviewer = \App\Models\User::findOrFail($request->input('reviewer_id'));
        $this->workflowService->assignTo($review, $reviewer, auth()->user());

        return response()->json([
            'success' => true,
            'message' => "Dossier assigné à {$reviewer->full_name}.",
        ]);
    }

    // =========================================================================
    // POST /api/v1/legal/reviews/{review}/start
    // =========================================================================

    /**
     * Démarre la révision — marque le début du traitement.
     *
     * @response 200 { message, data: { started_at } }
     */
    public function startReview(LegalReviewQueue $review): JsonResponse
    {
        $user = auth()->user();

        if ($review->assigned_to !== $user->id && ! $user->hasRole('admin')) {
            abort(403, 'Vous n\'êtes pas assigné à ce dossier.');
        }

        $review->startReview();

        return response()->json([
            'success' => true,
            'message' => 'Révision démarrée.',
            'data'    => ['started_at' => $review->fresh()->started_at?->toIso8601String()],
        ]);
    }

    // =========================================================================
    // POST /api/v1/legal/reviews/{review}/opinion
    // =========================================================================

    /**
     * Soumet l'avis juridique structuré.
     *
     * @response 201 { data: LegalOpinion }
     */
    public function issueOpinion(Request $request, LegalReviewQueue $review): JsonResponse
    {
        $validated = $request->validate([
            'verdict'              => 'required|in:approved,rejected,revision_required',
            'summary'              => 'required|string|min:50|max:5000',
            'public_comment'       => 'sometimes|nullable|string|max:2000',
            'private_notes'        => 'sometimes|nullable|string|max:5000',
            'document_reviews'     => 'sometimes|array',
            'document_reviews.*.doc_type'  => 'required_with:document_reviews|string',
            'document_reviews.*.status'    => 'required_with:document_reviews|in:ok,issue,missing',
            'document_reviews.*.comment'   => 'sometimes|nullable|string',
            'legal_risks'          => 'sometimes|nullable|array',
            'legal_risks.*'        => 'string|max:500',
            'required_corrections' => 'sometimes|nullable|array',
            'required_corrections.*.description' => 'required_with:required_corrections|string',
            'required_corrections.*.priority'    => 'sometimes|in:high,medium,low',
            'checklist'            => 'sometimes|nullable|array',
            'confidence_score'     => 'sometimes|nullable|integer|min:0|max:100',
        ]);

        $opinion = $this->workflowService->issueOpinion($review, auth()->user(), $validated);

        return response()->json([
            'success' => true,
            'message' => "Avis émis : {$opinion->verdict_label}.",
            'data'    => [
                'id'               => $opinion->id,
                'verdict'          => $opinion->verdict,
                'verdict_label'    => $opinion->verdict_label,
                'issued_at'        => $opinion->issued_at->toIso8601String(),
                'property_status'  => $opinion->property->fresh()->status,
            ],
        ], 201);
    }

    // =========================================================================
    // POST /api/v1/legal/reviews/{review}/reassign
    // =========================================================================

    /**
     * Réassigne un dossier à un autre conseiller (admin uniquement).
     *
     * @response 200 { message }
     */
    public function reassign(Request $request, LegalReviewQueue $review): JsonResponse
    {
        $this->authorize('reassign', $review);

        $request->validate([
            'reviewer_id' => 'required|uuid|exists:users,id',
        ]);

        $newReviewer = \App\Models\User::findOrFail($request->input('reviewer_id'));
        $this->workflowService->reassign($review, $newReviewer, auth()->user());

        return response()->json([
            'success' => true,
            'message' => "Dossier réassigné à {$newReviewer->full_name}.",
        ]);
    }

    // =========================================================================
    // GET /api/v1/legal/reviews/{review}/opinion
    // =========================================================================

    /**
     * Retourne l'avis juridique d'un dossier.
     * Le propriétaire ne voit que les champs publics.
     *
     * @response 200 { data: LegalOpinion }
     */
    public function getOpinion(LegalReviewQueue $review): JsonResponse
    {
        $opinion = $review->opinion;

        if (! $opinion) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun avis émis pour ce dossier.',
            ], 404);
        }

        $user = auth()->user();
        $isPrivileged = $user->hasAnyRole(['admin', 'legal']);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                   => $opinion->id,
                'verdict'              => $opinion->verdict,
                'verdict_label'        => $opinion->verdict_label,
                'summary'              => $opinion->summary,
                'public_comment'       => $opinion->public_comment,
                'required_corrections' => $opinion->required_corrections,
                'confidence_score'     => $isPrivileged ? $opinion->confidence_score : null,
                'document_reviews'     => $isPrivileged ? $opinion->document_reviews : null,
                'legal_risks'          => $isPrivileged ? $opinion->legal_risks : null,
                'private_notes'        => $isPrivileged ? $opinion->private_notes : null,
                'checklist'            => $isPrivileged ? $opinion->checklist : null,
                'issued_at'            => $opinion->issued_at->toIso8601String(),
                'reviewer'             => $opinion->reviewer->only(['first_name', 'last_name']),
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/legal/reviewers/{reviewer}/metrics
    // =========================================================================

    /**
     * Métriques de performance d'un conseiller juridique (admin uniquement).
     *
     * @response 200 { data: ReviewerMetrics }
     */
    public function reviewerMetrics(\App\Models\User $reviewer): JsonResponse
    {
        $this->authorize('viewMetrics', $reviewer);

        $metrics = $this->workflowService->getReviewerMetrics($reviewer);

        return response()->json([
            'success' => true,
            'data'    => $metrics,
        ]);
    }
}
