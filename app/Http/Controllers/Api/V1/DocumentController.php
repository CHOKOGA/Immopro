<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyDocument;
use App\Services\Document\ComplianceService;
use App\Services\Document\DocumentService;
use App\Services\Document\WatermarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Documents & Conformité (Module 3).
 * Expose upload sécurisé, accès contrôlé, validation juridique et analyse de conformité.
 */
class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService   $documentService,
        private readonly ComplianceService $complianceService,
        private readonly WatermarkService  $watermarkService,
    ) {}

    // =========================================================================
    // GET /api/v1/properties/{property}/documents
    // =========================================================================

    /**
     * Liste les documents d'un bien selon les droits du demandeur.
     *
     * @response 200 { data: [ DocumentResource ] }
     */
    public function index(Property $property): JsonResponse
    {
        $documents = $this->documentService->listForProperty($property, auth()->user());

        return response()->json([
            'success' => true,
            'data'    => $documents,
        ]);
    }

    // =========================================================================
    // POST /api/v1/properties/{property}/documents
    // =========================================================================

    /**
     * Upload sécurisé d'un document.
     * Chiffrement AES-256, checksum SHA-256, watermark automatique.
     *
     * @response 201 { data: PropertyDocument }
     */
    public function store(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'file'             => 'required|file|max:20480', // 20 Mo max
            'document_type_id' => 'required|integer|exists:document_types,id',
            'document_date'    => 'nullable|date|before_or_equal:today',
            'expiry_date'      => 'nullable|date|after:document_date',
            'notes'            => 'nullable|string|max:500',
        ]);

        $document = $this->documentService->upload(
            $property,
            $request->file('file'),
            $request->integer('document_type_id'),
            $request->user(),
            $request->only(['document_date', 'expiry_date', 'notes'])
        );

        return response()->json([
            'success' => true,
            'message' => 'Document uploadé avec succès. En attente de validation.',
            'data'    => [
                'id'               => $document->id,
                'document_type'    => $document->documentType,
                'status'           => $document->status,
                'version'          => $document->version,
                'readable_size'    => $document->readable_size,
                'has_watermark'    => $document->has_watermark,
                'uploaded_at'      => $document->created_at->toIso8601String(),
            ],
        ], 201);
    }

    // =========================================================================
    // GET /api/v1/documents/{document}/url
    // =========================================================================

    /**
     * Génère une URL signée temporaire (15 min) pour accéder à un document.
     * Enregistre l'accès dans le journal d'audit.
     *
     * @response 200 { url: string, expires_at: string, action: string }
     */
    public function getUrl(Request $request, PropertyDocument $document): JsonResponse
    {
        $request->validate([
            'action' => 'sometimes|in:view,download',
        ]);

        $action = $request->input('action', 'view');
        $url    = $this->documentService->getSecureUrl($document, $request->user(), $action);

        return response()->json([
            'success'    => true,
            'data'       => [
                'url'        => $url,
                'expires_at' => now()->addMinutes(15)->toIso8601String(),
                'action'     => $action,
            ],
        ]);
    }

    // =========================================================================
    // GET /api/v1/documents/{document}/forensic-url
    // =========================================================================

    /**
     * Génère un PDF avec watermark forensique personnalisé (nom du demandeur + date).
     * Réservé aux rôles legal et admin.
     *
     * @response 200 { url: string, expires_at: string }
     */
    public function getForensicUrl(PropertyDocument $document): JsonResponse
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['admin', 'legal'])) {
            abort(403, 'Accès réservé aux conseillers juridiques et administrateurs.');
        }

        if ($document->mime_type !== 'application/pdf') {
            return response()->json([
                'success' => false,
                'message' => 'Le watermark forensique est disponible uniquement pour les PDFs.',
            ], 422);
        }

        $url = $this->watermarkService->applyForensicWatermark($document, $user);

        return response()->json([
            'success' => true,
            'data'    => [
                'url'        => $url,
                'expires_at' => now()->addMinutes(30)->toIso8601String(),
            ],
        ]);
    }

    // =========================================================================
    // POST /api/v1/documents/{document}/approve
    // =========================================================================

    /**
     * Approuve un document — conseiller juridique / admin uniquement.
     *
     * @response 200 { message, data: { status } }
     */
    public function approve(Request $request, PropertyDocument $document): JsonResponse
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $this->documentService->approve($document, $request->user(), $request->input('notes'));

        return response()->json([
            'success' => true,
            'message' => 'Document approuvé.',
            'data'    => ['status' => $document->fresh()->status],
        ]);
    }

    // =========================================================================
    // POST /api/v1/documents/{document}/reject
    // =========================================================================

    /**
     * Rejette un document avec motif obligatoire.
     *
     * @response 200 { message }
     */
    public function reject(Request $request, PropertyDocument $document): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|min:10|max:2000',
        ]);

        $this->documentService->reject($document, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'message' => 'Document rejeté. Le propriétaire a été notifié.',
        ]);
    }

    // =========================================================================
    // DELETE /api/v1/documents/{document}
    // =========================================================================

    /**
     * Supprime un document (soft delete — le fichier S3 est conservé).
     * Seul le propriétaire ou un admin peut supprimer. Document pending uniquement.
     *
     * @response 200 { message }
     */
    public function destroy(PropertyDocument $document): JsonResponse
    {
        $user = auth()->user();

        $isOwner = $document->property->owner_id === $user->id;
        $isAdmin = $user->hasRole('admin');

        if (! $isOwner && ! $isAdmin) {
            abort(403);
        }

        // Seuls les documents en attente peuvent être supprimés
        if ($document->status !== PropertyDocument::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les documents en attente peuvent être supprimés.',
            ], 422);
        }

        $document->delete();

        // Recalcul du score de conformité
        $this->complianceService->recalculate($document->property);

        return response()->json([
            'success' => true,
            'message' => 'Document supprimé.',
        ]);
    }

    // =========================================================================
    // GET /api/v1/properties/{property}/documents/compliance
    // =========================================================================

    /**
     * Retourne le rapport de conformité documentaire d'un bien.
     * Inclut score, documents manquants, expirés et recommandation.
     *
     * @response 200 { data: ComplianceReport }
     */
    public function compliance(Property $property): JsonResponse
    {
        $user = auth()->user();

        // L'acheteur ne peut voir que le score, pas les détails
        if ($user->hasRole('buyer')) {
            $score = \App\Models\PropertyComplianceScore::where('property_id', $property->id)->first();
            return response()->json([
                'success' => true,
                'data'    => [
                    'score'       => $score?->score ?? 0,
                    'is_complete' => $score?->is_complete ?? false,
                ],
            ]);
        }

        $report = $this->complianceService->getReport($property);

        return response()->json([
            'success' => true,
            'data'    => $report,
        ]);
    }

    // =========================================================================
    // GET /api/v1/documents/{document}/history
    // =========================================================================

    /**
     * Retourne le journal des consultations d'un document (admin et legal uniquement).
     *
     * @response 200 { data: [ AccessLog ] }
     */
    public function accessHistory(PropertyDocument $document): JsonResponse
    {
        $user = auth()->user();

        if (! $user->hasAnyRole(['admin', 'legal'])) {
            abort(403, 'Historique réservé aux conseillers et administrateurs.');
        }

        $logs = $document->accessLogs()
            ->with('user:id,first_name,last_name,email')
            ->latest()
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    // =========================================================================
    // GET /api/v1/properties/{property}/documents/types
    // =========================================================================

    /**
     * Retourne les types de documents requis et optionnels pour un bien.
     * Utilisé par le frontend pour afficher la checklist de soumission.
     *
     * @response 200 { data: { required: [], optional: [] } }
     */
    public function requiredTypes(Property $property): JsonResponse
    {
        $types = \App\Models\DocumentType::forListingType($property->listing_type)->get();

        // Enrichir avec le statut de soumission actuel
        $submitted = PropertyDocument::where('property_id', $property->id)
            ->latestVersion()
            ->with('documentType:id,code')
            ->get()
            ->keyBy('document_type_id');

        $enriched = $types->map(function ($type) use ($submitted) {
            $doc = $submitted->get($type->id);
            return [
                'id'          => $type->id,
                'code'        => $type->code,
                'label'       => $type->label,
                'description' => $type->description,
                'is_required' => $type->is_required,
                'max_size_mb' => round($type->max_size_bytes / 1048576, 1),
                'allowed_mime_types' => $type->allowed_mime_types,
                // Statut actuel du document pour ce type
                'submitted'   => $doc !== null,
                'status'      => $doc?->status,
                'document_id' => $doc?->id,
                'version'     => $doc?->version,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'required' => $enriched->where('is_required', true)->values(),
                'optional' => $enriched->where('is_required', false)->values(),
            ],
        ]);
    }
}
