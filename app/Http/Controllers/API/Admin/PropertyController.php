<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\LegalDocument;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PropertyController extends Controller
{
    /**
     * Afficher toutes les propriétés avec filtres
     */
    public function index(Request $request): JsonResponse
    {
        $query = Property::query()->with(['owner', 'images', 'legalDocuments']);
        
        // Filtres
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->owner_id) {
            $query->where('owner_id', $request->owner_id);
        }
        if ($request->property_type) {
            $query->where('property_type', $request->property_type);
        }
        if ($request->city) {
            $query->where('city', 'like', '%' . $request->city . '%');
        }
        if ($request->price_min) {
            $query->where('price', '>=', $request->price_min);
        }
        if ($request->price_max) {
            $query->where('price', '<=', $request->price_max);
        }
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%')
                  ->orWhere('address', 'like', '%' . $request->search . '%');
            });
        }

        $properties = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'properties' => $properties
        ]);
    }

    /**
     * Valider une propriété
     */
    public function validate(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:validated,rejected',
            'rejection_reason' => 'required_if:status,rejected|string|max:500',
            'admin_notes' => 'nullable|string|max:1000'
        ]);

        $property->update([
            'status' => $request->status,
            'rejection_reason' => $request->rejection_reason,
            'admin_notes' => $request->admin_notes,
            'validated_at' => $request->status === 'validated' ? now() : null
        ]);

        // Notifier le propriétaire
        $this->notifyOwner($property, $request->status);

        return response()->json([
            'message' => 'Propriété ' . ($request->status === 'validated' ? 'validée' : 'rejetée') . ' avec succès',
            'property' => $property->load(['owner', 'legalDocuments'])
        ]);
    }

    /**
     * Modifier une propriété (admin)
     */
    public function update(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'is_available' => 'boolean',
            'admin_notes' => 'nullable|string|max:1000'
        ]);

        $property->update([
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'is_available' => $request->boolean('is_available'),
            'admin_notes' => $request->admin_notes
        ]);

        return response()->json([
            'message' => 'Propriété mise à jour avec succès',
            'property' => $property->load(['owner', 'legalDocuments'])
        ]);
    }

    /**
     * Supprimer une propriété (admin)
     */
    public function destroy(Property $property): JsonResponse
    {
        // Vérifier s'il y a des réservations actives
        if ($property->reservations()->where('status', 'active')->exists()) {
            return response()->json([
                'error' => 'Impossible de supprimer une propriété avec des réservations actives'
            ], 400);
        }

        // Supprimer les images et documents associés
        $property->images()->delete();
        $property->legalDocuments()->delete();
        
        $property->delete();

        return response()->json([
            'message' => 'Propriété supprimée avec succès'
        ]);
    }

    /**
     * Marquer un contenu comme frauduleux
     */
    public function markFraudulent(Request $request, Property $property): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500',
            'action' => 'required|in:warning,suspend,delete'
        ]);

        $property->update([
            'is_fraudulent' => true,
            'fraud_reason' => $request->reason,
            'fraud_action' => $request->action,
            'fraud_reported_at' => now()
        ]);

        // Appliquer l'action immédiate
        switch ($request->action) {
            case 'warning':
                $property->update(['is_available' => false]);
                break;
            case 'suspend':
                $property->update(['is_available' => false, 'status' => 'suspended']);
                break;
            case 'delete':
                $property->delete();
                return response()->json([
                    'message' => 'Propriété supprimée pour contenu frauduleux'
                ]);
                break;
        }

        // Suspendre le propriétaire si nécessaire
        if ($request->action === 'suspend') {
            $property->owner->update(['is_active' => false]);
        }

        return response()->json([
            'message' => 'Action anti-fraude appliquée avec succès',
            'property' => $property->load(['owner'])
        ]);
    }

    /**
     * Obtenir les statistiques globales des propriétés
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total_properties' => Property::count(),
            'pending_validation' => Property::where('status', 'pending')->count(),
            'validated' => Property::where('status', 'validated')->count(),
            'rejected' => Property::where('status', 'rejected')->count(),
            'available' => Property::where('is_available', true)->count(),
            'total_value' => Property::sum('price'),
            'avg_price' => Property::avg('price'),
            'this_month' => Property::whereMonth('created_at', date('m'))->count(),
            'fraudulent' => Property::where('is_fraudulent', true)->count(),
            'by_type' => Property::selectRaw('property_type, count(*) as count')
                ->groupBy('property_type')
                ->get(),
            'by_city' => Property::selectRaw('city, count(*) as count')
                ->groupBy('city')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get()
        ];

        return response()->json([
            'stats' => $stats
        ]);
    }

    /**
     * Actions en masse sur les propriétés
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'property_ids' => 'required|array',
            'action' => 'required|in:validate,reject,suspend,delete,mark_fraudulent',
            'property_ids.*' => 'exists:properties,id',
            'reason' => 'required_if:action,reject,mark_fraudulent|string|max:500'
        ]);

        $propertyIds = $request->property_ids;
        $action = $request->action;

        switch ($action) {
            case 'validate':
                Property::whereIn('id', $propertyIds)->update([
                    'status' => 'validated',
                    'validated_at' => now()
                ]);
                $message = 'Propriétés validées avec succès';
                break;
            case 'reject':
                Property::whereIn('id', $propertyIds)->update([
                    'status' => 'rejected',
                    'rejection_reason' => $request->reason
                ]);
                $message = 'Propriétés rejetées avec succès';
                break;
            case 'suspend':
                Property::whereIn('id', $propertyIds)->update([
                    'status' => 'suspended',
                    'is_available' => false
                ]);
                $message = 'Propriétés suspendues avec succès';
                break;
            case 'delete':
                // Vérifier les réservations actives
                $hasActiveReservations = Property::whereIn('id', $propertyIds)
                    ->whereHas('reservations', function($query) {
                        $query->where('status', 'active');
                    })
                    ->exists();
                
                if ($hasActiveReservations) {
                    return response()->json([
                        'error' => 'Impossible de supprimer des propriétés avec des réservations actives'
                    ], 400);
                }
                
                Property::whereIn('id', $propertyIds)->delete();
                $message = 'Propriétés supprimées avec succès';
                break;
            case 'mark_fraudulent':
                Property::whereIn('id', $propertyIds)->update([
                    'is_fraudulent' => true,
                    'fraud_reason' => $request->reason,
                    'fraud_reported_at' => now(),
                    'is_available' => false
                ]);
                $message = 'Propriétés marquées comme frauduleuses';
                break;
        }

        return response()->json([
            'message' => $message,
            'affected_properties' => count($propertyIds)
        ]);
    }

    /**
     * Exporter les propriétés
     */
    public function export(Request $request): JsonResponse
    {
        $format = $request->input('format', 'csv');
        $status = $request->input('status');
        
        $query = Property::query()->with(['owner', 'images']);
        
        if ($status) {
            $query->where('status', $status);
        }

        $properties = $query->get();

        // Logique d'exportation à implémenter
        return response()->json([
            'message' => 'Exportation en cours de développement',
            'format' => $format,
            'count' => $properties->count()
        ]);
    }

    /**
     * Obtenir les propriétés signalées
     */
    public function flagged(): JsonResponse
    {
        $properties = Property::where('is_fraudulent', true)
            ->orWhere('status', 'suspended')
            ->with(['owner', 'legalDocuments'])
            ->orderBy('fraud_reported_at', 'desc')
            ->paginate(15);

        return response()->json([
            'properties' => $properties
        ]);
    }

    /**
     * Notifier le propriétaire
     */
    private function notifyOwner(Property $property, string $status): void
    {
        // Implémentation de la notification à faire
        // Email, SMS, notification in-app
    }
}
