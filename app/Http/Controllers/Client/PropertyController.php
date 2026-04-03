<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PropertyController extends Controller
{
    /**
     * Afficher la liste des propriétés avec filtres
     */
    public function index(Request $request): JsonResponse
    {
        $query = Property::query()
            ->where('is_active', true)
            ->with(['owner', 'images']);

        // Filtres
        if ($request->price_min) {
            $query->where('price', '>=', $request->price_min);
        }
        if ($request->price_max) {
            $query->where('price', '<=', $request->price_max);
        }
        if ($request->city) {
            $query->where('city', 'like', '%' . $request->city . '%');
        }
        if ($request->property_type) {
            $query->where('property_type', $request->property_type);
        }
        if ($request->bedrooms) {
            $query->where('bedrooms', '>=', $request->bedrooms);
        }

        $properties = $query->paginate(12);

        return response()->json([
            'properties' => $properties,
            'filters' => $request->all()
        ]);
    }

    /**
     * Afficher les détails d'une propriété
     */
    public function show(Property $property): JsonResponse
    {
        $property->load(['owner', 'images', 'features', 'nearbyPlaces']);

        // Vérifier si le bien est dans les favoris de l'utilisateur
        $isFavorite = false;
        // TODO: Implement favorites relationship when Favorite model is ready

        return response()->json([
            'property' => $property,
            'is_favorite' => $isFavorite,
            'similar_properties' => $this->getSimilarProperties($property)
        ]);
    }

    /**
     * Ajouter/retirer des favoris (TODO: Implement when Favorite model is ready)
     */
    public function toggleFavorite(Property $property): JsonResponse
    {
        // TODO: Implement favorites functionality
        return response()->json([
            'success' => false,
            'message' => 'Favorites feature not yet implemented',
        ], 501);
    }

    /**
     * Comparer des propriétés
     */
    public function compare(Request $request): JsonResponse
    {
        $propertyIds = $request->input('property_ids', []);
        
        if (count($propertyIds) < 2 || count($propertyIds) > 4) {
            return response()->json([
                'error' => 'Veuillez sélectionner entre 2 et 4 propriétés'
            ], 400);
        }

        $properties = Property::whereIn('id', $propertyIds)
            ->with(['owner', 'images'])
            ->get();

        return response()->json([
            'properties' => $properties
        ]);
    }

    /**
     * Partager une propriété
     */
    public function share(Property $property, Request $request): JsonResponse
    {
        $shareLink = route('client.properties.show', $property->id);
        
        return response()->json([
            'share_link' => $shareLink,
            'whatsapp_link' => "https://wa.me/?text=" . urlencode(
                "Découvrez ce bien immobilier: " . $property->title . " " . $shareLink
            )
        ]);
    }

    /**
     * Obtenir des propriétés similaires
     */
    private function getSimilarProperties(Property $property)
    {
        return Property::where('id', '!=', $property->id)
            ->where('city', $property->city)
            ->where('property_type', $property->property_type)
            ->where('price', '>=', $property->price * 0.8)
            ->where('price', '<=', $property->price * 1.2)
            ->limit(3)
            ->get();
    }
}
