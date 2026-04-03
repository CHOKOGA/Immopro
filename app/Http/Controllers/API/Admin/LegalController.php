<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalDocument;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class LegalController extends Controller
{
    /**
     * Afficher tous les documents légaux
     */
    public function index(Request $request): JsonResponse
    {
        $query = LegalDocument::query()->with(['property', 'property.owner']);
        
        // Filtres
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->document_type) {
            $query->where('document_type', $request->document_type);
        }
        if ($request->property_id) {
            $query->where('property_id', $request->property_id);
        }
        if ($request->owner_id) {
            $query->whereHas('property', function($q) use ($request) {
                $q->where('owner_id', $request->owner_id);
            });
        }
        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        $documents = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'documents' => $documents
        ]);
    }

    /**
     * Obtenir les documents en attente de validation
     */
    public function pending(): JsonResponse
    {
        $documents = LegalDocument::where('status', 'pending')
            ->with(['property', 'property.owner'])
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'asc')
            ->paginate(15);

        return response()->json([
            'documents' => $documents
        ]);
    }

    /**
     * Examiner un document légal
     */
    public function review(Request $request, LegalDocument $document): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:validated,rejected',
            'legal_notes' => 'nullable|string|max:2000',
            'rejection_reason' => 'required_if:status,rejected|string|max:1000',
            'requires_additional_docs' => 'boolean',
            'additional_requirements' => 'required_if:requires_additional_docs,true|array'
        ]);

        $document->update([
            'status' => $request->status,
            'legal_notes' => $request->legal_notes,
            'rejection_reason' => $request->rejection_reason,
            'requires_additional_docs' => $request->boolean('requires_additional_docs'),
            'additional_requirements' => $request->additional_requirements,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now()
        ]);

        // Mettre à jour le statut de la propriété si nécessaire
        $this->updatePropertyStatus($document);

        // Notifier le propriétaire
        $this->notifyOwner($document);

        return response()->json([
            'message' => 'Document examiné avec succès',
            'document' => $document->load(['property', 'property.owner'])
        ]);
    }

    /**
     * Donner un avis juridique
     */
    public function provideAdvice(Request $request, LegalDocument $document): JsonResponse
    {
        $request->validate([
            'legal_advice' => 'required|string|max:2000',
            'risk_level' => 'required|in:low,medium,high',
            'recommendations' => 'nullable|array',
            'next_steps' => 'nullable|array'
        ]);

        $document->update([
            'legal_advice' => $request->legal_advice,
            'risk_level' => $request->risk_level,
            'recommendations' => $request->recommendations,
            'next_steps' => $request->next_steps,
            'advice_provided_by' => Auth::id(),
            'advice_provided_at' => now()
        ]);

        return response()->json([
            'message' => 'Avis juridique fourni avec succès',
            'document' => $document
        ]);
    }

    /**
     * Demander des documents supplémentaires
     */
    public function requestAdditional(Request $request, LegalDocument $document): JsonResponse
    {
        $request->validate([
            'additional_requirements' => 'required|array',
            'additional_requirements.*' => 'string|max:255',
            'deadline' => 'required|date|after:today',
            'message' => 'nullable|string|max:1000'
        ]);

        $document->update([
            'requires_additional_docs' => true,
            'additional_requirements' => $request->additional_requirements,
            'additional_deadline' => $request->deadline,
            'additional_message' => $request->message,
            'status' => 'pending_additional'
        ]);

        // Notifier le propriétaire
        $this->notifyOwnerAdditional($document);

        return response()->json([
            'message' => 'Documents supplémentaires demandés avec succès',
            'document' => $document
        ]);
    }

    /**
     * Approuver définitivement un document
     */
    public function finalApprove(LegalDocument $document): JsonResponse
    {
        // Vérifier que le document est déjà validé
        if ($document->status !== 'validated') {
            return response()->json([
                'error' => 'Le document doit être validé avant approbation finale'
            ], 400);
        }

        $document->update([
            'status' => 'approved',
            'final_approved_by' => Auth::id(),
            'final_approved_at' => now()
        ]);

        // Mettre à jour le statut de la propriété
        $this->updatePropertyStatus($document);

        return response()->json([
            'message' => 'Document approuvé définitivement',
            'document' => $document
        ]);
    }

    /**
     * Obtenir les statistiques juridiques
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total_documents' => LegalDocument::count(),
            'pending_review' => LegalDocument::where('status', 'pending')->count(),
            'validated' => LegalDocument::where('status', 'validated')->count(),
            'rejected' => LegalDocument::where('status', 'rejected')->count(),
            'approved' => LegalDocument::where('status', 'approved')->count(),
            'requires_additional' => LegalDocument::where('requires_additional_docs', true)->count(),
            'high_risk' => LegalDocument::where('risk_level', 'high')->count(),
            'medium_risk' => LegalDocument::where('risk_level', 'medium')->count(),
            'low_risk' => LegalDocument::where('risk_level', 'low')->count(),
            'this_month' => LegalDocument::whereMonth('created_at', date('m'))->count(),
            'avg_review_time' => $this->calculateAverageReviewTime(),
            'by_type' => LegalDocument::selectRaw('document_type, count(*) as count')
                ->groupBy('document_type')
                ->get(),
            'overdue' => LegalDocument::where('requires_additional_docs', true)
                ->where('additional_deadline', '<', now())
                ->count()
        ];

        return response()->json([
            'stats' => $stats
        ]);
    }

    /**
     * Gérer les délais (24h)
     */
    public function deadlines(): JsonResponse
    {
        $deadline = now()->subHours(24);
        
        $overdueDocuments = LegalDocument::where('status', 'pending')
            ->where('created_at', '<', $deadline)
            ->with(['property', 'property.owner'])
            ->get();

        $upcomingDeadlines = LegalDocument::where('requires_additional_docs', true)
            ->whereBetween('additional_deadline', [now(), now()->addHours(24)])
            ->with(['property', 'property.owner'])
            ->get();

        return response()->json([
            'overdue_documents' => $overdueDocuments,
            'upcoming_deadlines' => $upcomingDeadlines,
            'overdue_count' => $overdueDocuments->count(),
            'upcoming_count' => $upcomingDeadlines->count()
        ]);
    }

    /**
     * Actions en masse
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'document_ids' => 'required|array',
            'action' => 'required|in:validate,reject,approve,request_additional',
            'document_ids.*' => 'exists:legal_documents,id',
            'rejection_reason' => 'required_if:action,reject|string|max:1000',
            'additional_requirements' => 'required_if:action,request_additional|array',
            'deadline' => 'required_if:action,request_additional|date|after:today'
        ]);

        $documentIds = $request->document_ids;
        $action = $request->action;

        switch ($action) {
            case 'validate':
                LegalDocument::whereIn('id', $documentIds)->update([
                    'status' => 'validated',
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now()
                ]);
                $message = 'Documents validés avec succès';
                break;
            case 'reject':
                LegalDocument::whereIn('id', $documentIds)->update([
                    'status' => 'rejected',
                    'rejection_reason' => $request->rejection_reason,
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now()
                ]);
                $message = 'Documents rejetés avec succès';
                break;
            case 'approve':
                LegalDocument::whereIn('id', $documentIds)->where('status', 'validated')->update([
                    'status' => 'approved',
                    'final_approved_by' => Auth::id(),
                    'final_approved_at' => now()
                ]);
                $message = 'Documents approuvés avec succès';
                break;
            case 'request_additional':
                LegalDocument::whereIn('id', $documentIds)->update([
                    'requires_additional_docs' => true,
                    'additional_requirements' => $request->additional_requirements,
                    'additional_deadline' => $request->deadline,
                    'status' => 'pending_additional'
                ]);
                $message = 'Documents supplémentaires demandés avec succès';
                break;
        }

        // Mettre à jour les statuts des propriétés concernées
        $this->bulkUpdateProperties($documentIds);

        return response()->json([
            'message' => $message,
            'affected_documents' => count($documentIds)
        ]);
    }

    /**
     * Exporter les documents
     */
    public function export(Request $request): JsonResponse
    {
        $format = $request->input('format', 'csv');
        $status = $request->input('status');
        
        $query = LegalDocument::query()->with(['property', 'property.owner']);
        
        if ($status) {
            $query->where('status', $status);
        }

        $documents = $query->get();

        return response()->json([
            'message' => 'Exportation en cours de développement',
            'format' => $format,
            'count' => $documents->count()
        ]);
    }

    /**
     * Mettre à jour le statut de la propriété
     */
    private function updatePropertyStatus(LegalDocument $document): void
    {
        $property = $document->property;
        $allDocuments = $property->legalDocuments;

        // Vérifier si tous les documents sont approuvés
        $approvedCount = $allDocuments->where('status', 'approved')->count();
        $requiredCount = $allDocuments->where('document_type', '!=', 'optional')->count();

        if ($approvedCount === $requiredCount) {
            $property->update(['legal_status' => 'complete']);
        } elseif ($document->status === 'rejected') {
            $property->update(['legal_status' => 'rejected']);
        } else {
            $property->update(['legal_status' => 'pending']);
        }
    }

    /**
     * Mettre à jour les propriétés en masse
     */
    private function bulkUpdateProperties(array $documentIds): void
    {
        $properties = Property::whereHas('legalDocuments', function($query) use ($documentIds) {
            $query->whereIn('id', $documentIds);
        })->get();

        foreach ($properties as $property) {
            $this->updatePropertyStatus($property->legalDocuments->first());
        }
    }

    /**
     * Calculer le temps moyen de révision
     */
    private function calculateAverageReviewTime(): float
    {
        $documents = LegalDocument::whereNotNull('reviewed_at')
            ->whereNotNull('created_at')
            ->get();

        if ($documents->isEmpty()) return 0;

        $totalMinutes = $documents->sum(function($doc) {
            return $doc->created_at->diffInMinutes($doc->reviewed_at);
        });

        return round($totalMinutes / $documents->count(), 2);
    }

    /**
     * Notifier le propriétaire
     */
    private function notifyOwner(LegalDocument $document): void
    {
        // Implémentation de la notification à faire
    }

    /**
     * Notifier pour documents supplémentaires
     */
    private function notifyOwnerAdditional(LegalDocument $document): void
    {
        // Implémentation de la notification à faire
    }
}
