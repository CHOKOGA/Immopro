<?php

namespace App\Http\Controllers\API\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    /**
     * Afficher les propriétés du propriétaire
     */
    public function index(): JsonResponse
    {
        $owner = Auth::user();
        
        $properties = $owner->properties()
            ->with(['images', 'reservations', 'payments'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'properties' => $properties
        ]);
    }

    /**
     * Ajouter une nouvelle propriété
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'property_type' => 'required|in:apartment,house,studio,loft',
            'price' => 'required|numeric|min:0',
            'address' => 'required|string',
            'city' => 'required|string',
            'country_code' => 'required|string|size:2',
            'bedrooms' => 'required|integer|min:0',
            'bathrooms' => 'required|integer|min:0',
            'surface_area' => 'required|numeric|min:0',
            'is_available' => 'boolean',
            'features' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $owner = Auth::user();

        $property = $owner->properties()->create([
            'title' => $request->title,
            'description' => $request->description,
            'property_type' => $request->property_type,
            'price' => $request->price,
            'address' => $request->address,
            'city' => $request->city,
            'country_code' => $request->country_code,
            'bedrooms' => $request->bedrooms,
            'bathrooms' => $request->bathrooms,
            'surface_area' => $request->surface_area,
            'is_available' => $request->boolean('is_available', true),
            'status' => 'pending', // En attente de validation
        ]);

        // Ajouter les caractéristiques
        if ($request->features) {
            $property->features()->createMany($request->features);
        }

        // Ajouter les images (à implémenter avec le stockage)
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                // Logique d'upload d'images à implémenter
                $property->images()->create([
                    'url' => 'placeholder', // Remplacer par l'URL réelle
                    'alt_text' => $property->title
                ]);
            }
        }

        return response()->json([
            'message' => 'Propriété ajoutée avec succès',
            'property' => $property->load(['images', 'features'])
        ]);
    }

    /**
     * Mettre à jour une propriété
     */
    public function update(Request $request, Property $property): JsonResponse
    {
        $owner = Auth::user();

        // Vérifier que la propriété appartient au propriétaire
        if ($property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'is_available' => 'boolean',
            'features' => 'nullable|array'
        ]);

        $property->update([
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'is_available' => $request->boolean('is_available'),
        ]);

        // Mettre à jour les caractéristiques
        if ($request->features) {
            $property->features()->delete();
            $property->features()->createMany($request->features);
        }

        return response()->json([
            'message' => 'Propriété mise à jour avec succès',
            'property' => $property->load(['images', 'features'])
        ]);
    }

    /**
     * Supprimer une propriété
     */
    public function destroy(Property $property): JsonResponse
    {
        $owner = Auth::user();

        // Vérifier que la propriété appartient au propriétaire
        if ($property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        // Vérifier qu'il n'y a pas de réservations actives
        if ($property->reservations()->where('status', 'active')->exists()) {
            return response()->json([
                'error' => 'Impossible de supprimer une propriété avec des réservations actives'
            ], 400);
        }

        $property->delete();

        return response()->json([
            'message' => 'Propriété supprimée avec succès'
        ]);
    }

    /**
     * Activer/Désactiver une propriété
     */
    public function toggleAvailability(Property $property): JsonResponse
    {
        $owner = Auth::user();

        // Vérifier que la propriété appartient au propriétaire
        if ($property->owner_id !== $owner->id) {
            return response()->json([
                'error' => 'Non autorisé'
            ], 403);
        }

        $property->update([
            'is_available' => !$property->is_available
        ]);

        $status = $property->is_available ? 'activée' : 'désactivée';

        return response()->json([
            'message' => "Propriété {$status} avec succès",
            'property' => $property
        ]);
    }

    /**
     * Obtenir les statistiques du propriétaire
     */
    public function stats(): JsonResponse
    {
        $owner = Auth::user();
        
        $properties = $owner->properties();
        $totalProperties = $properties->count();
        $activeProperties = $properties->where('is_available', true)->count();
        
        $reservations = Reservation::whereHas('property', function($query) use ($owner) {
            $query->where('owner_id', $owner->id);
        });
        
        $totalReservations = $reservations->count();
        $activeReservations = $reservations->where('status', 'active')->count();
        
        $totalRevenue = Payment::whereHas('property', function($query) use ($owner) {
            $query->where('owner_id', $owner->id);
        })->where('status', 'completed')->sum('amount');

        return response()->json([
            'total_properties' => $totalProperties,
            'active_properties' => $activeProperties,
            'total_reservations' => $totalReservations,
            'active_reservations' => $activeReservations,
            'total_revenue' => $totalRevenue,
            'occupancy_rate' => $totalProperties > 0 ? ($activeReservations / $totalProperties) * 100 : 0
        ]);
    }

    /**
     * Gérer plusieurs propriétés
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'property_ids' => 'required|array',
            'action' => 'required|in:activate,deactivate,delete',
            'property_ids.*' => 'exists:properties,id'
        ]);

        $owner = Auth::user();
        $propertyIds = $request->property_ids;

        // Vérifier que toutes les propriétés appartiennent au propriétaire
        $validProperties = $owner->properties()
            ->whereIn('id', $propertyIds)
            ->pluck('id')
            ->toArray();

        if (count($validProperties) !== count($propertyIds)) {
            return response()->json([
                'error' => 'Certaines propriétés ne vous appartiennent pas'
            ], 403);
        }

        switch ($request->action) {
            case 'activate':
                Property::whereIn('id', $propertyIds)->update(['is_available' => true]);
                $message = 'Propriétés activées avec succès';
                break;
            case 'deactivate':
                Property::whereIn('id', $propertyIds)->update(['is_available' => false]);
                $message = 'Propriétés désactivées avec succès';
                break;
            case 'delete':
                // Vérifier qu'il n'y a pas de réservations actives
                $hasActiveReservations = Reservation::whereIn('property_id', $propertyIds)
                    ->where('status', 'active')
                    ->exists();
                
                if ($hasActiveReservations) {
                    return response()->json([
                        'error' => 'Impossible de supprimer des propriétés avec des réservations actives'
                    ], 400);
                }
                
                Property::whereIn('id', $propertyIds)->delete();
                $message = 'Propriétés supprimées avec succès';
                break;
        }

        return response()->json([
            'message' => $message,
            'affected_properties' => count($propertyIds)
        ]);
    }
}
