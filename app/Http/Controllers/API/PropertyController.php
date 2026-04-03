<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\User;
use App\Models\Favorite;
use App\Models\Reservation;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PropertyController extends Controller
{
    /**
     * Display a listing of properties with filters
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'property_type' => 'nullable|in:apartment,house,studio,loft,villa,penthouse,townhouse,commercial,land,garage,other',
            'transaction_type' => 'nullable|in:sale,rent,sale_rent',
            'city' => 'nullable|string|max:100',
            'price_min' => 'nullable|numeric|min:0',
            'price_max' => 'nullable|numeric|min:0',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'surface_min' => 'nullable|numeric|min:0',
            'surface_max' => 'nullable|numeric|min:0',
            'featured' => 'boolean',
            'sort_by' => 'nullable|in:price_asc,price_desc,created_asc,created_desc,views_desc,favorites_desc',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius' => 'nullable|numeric|min:1|max:100',
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $query = Property::active()
                ->available()
                ->published()
                ->with(['owner']);

            // Apply filters
            if ($request->search) {
                $query->where(function ($q) use ($request) {
                    $q->where('title', 'like', '%' . $request->search . '%')
                      ->orWhere('description', 'like', '%' . $request->search . '%')
                      ->orWhere('address', 'like', '%' . $request->search . '%')
                      ->orWhere('city', 'like', '%' . $request->search . '%');
                });
            }

            if ($request->property_type) {
                $query->where('property_type', $request->property_type);
            }

            if ($request->transaction_type) {
                $query->where('transaction_type', $request->transaction_type);
            }

            if ($request->city) {
                $query->where('city', $request->city);
            }

            if ($request->price_min) {
                $query->where('price', '>=', $request->price_min);
            }

            if ($request->price_max) {
                $query->where('price', '<=', $request->price_max);
            }

            if ($request->bedrooms) {
                $query->where('bedrooms', $request->bedrooms);
            }

            if ($request->bathrooms) {
                $query->where('bathrooms', $request->bathrooms);
            }

            if ($request->surface_min) {
                $query->where('surface_area', '>=', $request->surface_min);
            }

            if ($request->surface_max) {
                $query->where('surface_area', '<=', $request->surface_max);
            }

            if ($request->featured) {
                $query->featured();
            }

            // Location-based search
            if ($request->latitude && $request->longitude && $request->radius) {
                $query->nearLocation($request->latitude, $request->longitude, $request->radius);
            }

            // Apply sorting
            $sortBy = $request->sort_by ?? 'created_desc';
            switch ($sortBy) {
                case 'price_asc':
                    $query->orderBy('price', 'asc');
                    break;
                case 'price_desc':
                    $query->orderBy('price', 'desc');
                    break;
                case 'created_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'created_desc':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'views_desc':
                    $query->orderBy('views_count', 'desc');
                    break;
                case 'favorites_desc':
                    $query->orderBy('favorites_count', 'desc');
                    break;
                default:
                    $query->orderBy('created_at', 'desc');
            }

            // Pagination
            $perPage = $request->per_page ?? 15;
            $properties = $query->paginate($perPage);

            // Increment views for returned properties (only for authenticated users)
            if (Auth::check()) {
                $propertyIds = $properties->pluck('id');
                Property::whereIn('id', $propertyIds)->increment('views_count');
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'properties' => $properties,
                    'filters' => [
                        'search' => $request->search,
                        'property_type' => $request->property_type,
                        'transaction_type' => $request->transaction_type,
                        'city' => $request->city,
                        'price_range' => [
                            'min' => $request->price_min,
                            'max' => $request->price_max,
                        ],
                        'bedrooms' => $request->bedrooms,
                        'bathrooms' => $request->bathrooms,
                        'surface_range' => [
                            'min' => $request->surface_min,
                            'max' => $request->surface_max,
                        ],
                        'featured' => $request->featured,
                        'sort_by' => $sortBy,
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch properties',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified property
     */
    public function show(string $id): JsonResponse
    {
        try {
            $property = Property::with(['owner'])
            ->findOrFail($id);

            // Check if property is accessible
            if (!$property->is_active && !Auth::check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Property not available',
                ], 404);
            }

            // Increment view count
            $property->incrementViews();

            // Check if user has favorited this property
            $isFavorited = false;
            // TODO: Implement favorites relationship when Favorite model is ready

            // Get similar properties
            $similarProperties = Property::where('id', '!=', $property->id)
                ->where('property_type', $property->property_type)
                ->where('transaction_type', $property->transaction_type)
                ->where('city', $property->city)
                ->active()
                ->available()
                ->published()
                ->with(['owner', 'images'])
                ->limit(6)
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'property' => $property,
                    'is_favorited' => $isFavorited,
                    'similar_properties' => $similarProperties,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch property',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created property
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'property_type' => 'required|in:apartment,house,studio,loft,villa,penthouse,townhouse,commercial,land,garage,other',
            'transaction_type' => 'required|in:sale,rent,sale_rent',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'country_code' => 'required|string|size:2',
            'postal_code' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'surface_area' => 'required|numeric|min:0',
            'land_area' => 'nullable|numeric|min:0',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'parking_spaces' => 'nullable|integer|min:0',
            'year_built' => 'nullable|integer|min:1800|max:' . date('Y'),
            'floor_number' => 'nullable|integer|min:0',
            'total_floors' => 'nullable|integer|min:0',
            'energy_rating' => 'nullable|string|max:10',
            'furnished' => 'boolean',
            'available_from' => 'nullable|date|after_or_equal:today',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = Auth::user();

            // Check if user can create properties
            if (!$user->can_create_properties) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have reached your property limit. Upgrade your subscription to add more properties.',
                    'error' => 'property_limit_reached',
                ], 403);
            }

            $propertyData = $request->only([
                'title',
                'description',
                'property_type',
                'transaction_type',
                'price',
                'currency',
                'address',
                'city',
                'country_code',
                'postal_code',
                'latitude',
                'longitude',
                'surface_area',
                'land_area',
                'bedrooms',
                'bathrooms',
                'parking_spaces',
                'year_built',
                'floor_number',
                'total_floors',
                'energy_rating',
                'furnished',
                'available_from',
            ]);

            $propertyData['owner_id'] = $user->id;
            $propertyData['status'] = 'draft';
            $propertyData['legal_status'] = 'pending';
            $propertyData['is_active'] = false;
            $propertyData['is_available'] = true;

            $property = Property::create($propertyData);

            // Handle images (you'll need to implement image upload)
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    // Implement image upload logic here
                    // $imagePath = $image->store('properties/' . $property->id, 'public');
                    // $property->images()->create([
                    //     'url' => $imagePath,
                    //     'alt_text' => $property->title . ' - Image ' . ($index + 1),
                    //     'is_main' => $index === 0,
                    // ]);
                }
            }

            // Generate SEO metadata
            $property->update([
                'seo_title' => $property->title . ' - ' . $property->city,
                'seo_description' => Str::limit(strip_tags($property->description), 160),
                'meta_keywords' => [
                    $property->property_type,
                    $property->transaction_type,
                    $property->city,
                    'immobilier',
                    'location',
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Property created successfully',
                'data' => [
                    'property' => $property->load(['owner']),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create property',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified property
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'surface_area' => 'required|numeric|min:0',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'parking_spaces' => 'nullable|integer|min:0',
            'furnished' => 'boolean',
            'available_from' => 'nullable|date|after_or_equal:today',
            'features' => 'nullable|array',
            'features.*.name' => 'required|string|max:255',
            'features.*.value' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = Auth::user();
            $property = Property::findOrFail($id);

            // Check permissions
            if (!$property->canBeEditedBy($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to edit this property',
                ], 403);
            }

            $propertyData = $request->only([
                'title',
                'description',
                'price',
                'currency',
                'address',
                'city',
                'surface_area',
                'bedrooms',
                'bathrooms',
                'parking_spaces',
                'furnished',
                'available_from',
            ]);

            $property->update($propertyData);

            // Update features
            if ($request->features) {
                $property->features()->delete();
                $property->features()->createMany($request->features);
            }

            // Update SEO metadata
            $property->update([
                'seo_title' => $property->title . ' - ' . $property->city,
                'seo_description' => Str::limit(strip_tags($property->description), 160),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Property updated successfully',
                'data' => [
                    'property' => $property->load(['owner', 'features']),
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update property',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified property
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $property = Property::findOrFail($id);

            // Check permissions
            if (!$property->canBeDeletedBy($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to delete this property or it has active reservations',
                ], 403);
            }

            $property->delete();

            return response()->json([
                'success' => true,
                'message' => 'Property deleted successfully',
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete property',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle property availability
     */
    public function toggleAvailability(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $property = Property::findOrFail($id);

            // Check permissions
            if (!$property->canBeEditedBy($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to edit this property',
                ], 403);
            }

            $property->update([
                'is_available' => !$property->is_available,
            ]);

            $status = $property->is_available ? 'activated' : 'deactivated';

            return response()->json([
                'success' => true,
                'message' => "Property {$status} successfully",
                'data' => [
                    'property' => $property,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle property availability',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle favorite status (TODO: Implement when Favorite model is ready)
     */
    public function toggleFavorite(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $property = Property::findOrFail($id);

            // TODO: Implement favorites functionality
            return response()->json([
                'success' => false,
                'message' => 'Favorites feature not yet implemented',
            ], 501);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle favorite',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's favorite properties (TODO: Implement when Favorite model is ready)
     */
    public function favorites(Request $request): JsonResponse
    {
        try {
            // TODO: Implement favorites functionality
            return response()->json([
                'success' => false,
                'message' => 'Favorites feature not yet implemented',
            ], 501);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch favorites',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get property statistics for owner
     */
    public function stats(): JsonResponse
    {
        try {
            $user = Auth::user();

            if ($user->role !== 'owner') {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access',
                ], 403);
            }

            $properties = Property::where('owner_id', $user->id);
            $reservations = Reservation::whereHas('property', fn($q) => $q->where('owner_id', $user->id));

            $stats = [
                'total_properties' => $properties->count(),
                'active_properties' => $properties->where('is_active', true)->count(),
                'published_properties' => $properties->where('status', 'published')->count(),
                'total_reservations' => $reservations->count(),
                'active_reservations' => $reservations->where('status', 'active')->count(),
                'total_views' => $properties->sum('views_count'),
                'total_favorites' => $properties->sum('favorites_count'),
                'total_revenue' => Payment::whereHas('reservation', fn($q) => $q->whereHas('property', fn($q) => $q->where('owner_id', $user->id)))->where('status', 'completed')->sum('amount'),
                'properties_by_type' => $properties->selectRaw('property_type, count(*) as count')
                    ->groupBy('property_type')
                    ->pluck('count', 'property_type')
                    ->toArray(),
                'properties_by_status' => $properties->selectRaw('status, count(*) as count')
                    ->groupBy('status')
                    ->pluck('count', 'status')
                    ->toArray(),
                'reservations_by_status' => $reservations->selectRaw('status, count(*) as count')
                    ->groupBy('status')
                    ->pluck('count', 'status')
                    ->toArray(),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
