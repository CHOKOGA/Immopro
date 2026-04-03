<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class PropertyController extends Controller
{
    use AuthorizesRequests;
    /**
     * Display the property creation form.
     */
    public function create()
    {
        return Inertia::render('owner/create-property');
    }

    /**
     * Store a newly created property in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'listing_type' => 'required|in:sale,rent',
            'category' => 'required|string',
            'surface_area' => 'required|integer|min:1',
            'rooms' => 'required|integer|min:0',
            'bedrooms' => 'required|integer|min:0',
            'bathrooms' => 'required|integer|min:0',
            'floor_number' => 'nullable|integer|min:0',
            'total_floors' => 'nullable|integer|min:0',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'price' => 'required|integer|min:0',
            'amenities' => 'nullable|array',
            'amenities.*' => 'string',
            'features' => 'nullable|string',
            'status' => 'required|in:draft,pending_validation',
        ]);

        // Create the property
        $property = Property::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'listing_type' => $validated['listing_type'],
            'category' => $validated['category'],
            'surface_area' => $validated['surface_area'],
            'rooms' => $validated['rooms'],
            'bedrooms' => $validated['bedrooms'],
            'bathrooms' => $validated['bathrooms'],
            'floor_number' => $validated['floor_number'] ?? null,
            'total_floors' => $validated['total_floors'] ?? null,
            'address' => $validated['address'],
            'city' => $validated['city'],
            'district' => $validated['district'],
            'price' => $validated['price'],
            'amenities' => $validated['amenities'] ?? [],
            'features' => $validated['features'] ?? '',
            'status' => $validated['status'],
            'owner_id' => Auth::id(),
            'slug' => Str::slug($validated['title']) . '-' . time(),
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        // Handle file uploads if any
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $path = $file->store('property-documents', 's3');
                
                PropertyDocument::create([
                    'property_id' => $property->id,
                    'filename' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'document_type' => $this->detectDocumentType($file->getClientOriginalName()),
                ]);
            }
        }

        // Send notification if submitted for validation
        if ($validated['status'] === 'pending_validation') {
            $this->sendValidationNotification($property);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', $validated['status'] === 'draft' 
                ? 'Annonce sauvegardée en brouillon' 
                : 'Annonce soumise pour validation'
            );
    }

    /**
     * Display the specified property.
     */
    public function show(Property $property)
    {
        $this->authorize('view', $property);
        
        $property->load(['documents', 'owner']);
        
        return Inertia::render('properties/show', [
            'property' => $property
        ]);
    }

    /**
     * Update the specified property in storage.
     */
    public function update(Request $request, Property $property)
    {
        $this->authorize('update', $property);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'listing_type' => 'required|in:sale,rent',
            'category' => 'required|string',
            'surface_area' => 'required|integer|min:1',
            'rooms' => 'required|integer|min:0',
            'bedrooms' => 'required|integer|min:0',
            'bathrooms' => 'required|integer|min:0',
            'floor_number' => 'nullable|integer|min:0',
            'total_floors' => 'nullable|integer|min:0',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'price' => 'required|integer|min:0',
            'amenities' => 'nullable|array',
            'amenities.*' => 'string',
            'features' => 'nullable|string',
        ]);

        $property->update($validated);

        return redirect()->back()->with('success', 'Annonce mise à jour avec succès');
    }

    /**
     * Remove the specified property from storage.
     */
    public function destroy(Property $property)
    {
        $this->authorize('delete', $property);

        // Delete associated documents from S3
        foreach ($property->documents as $document) {
            Storage::disk('s3')->delete($document->file_path);
            $document->delete();
        }

        $property->delete();

        return redirect()->route('owner.dashboard')
            ->with('success', 'Annonce supprimée avec succès');
    }

    /**
     * Toggle property availability.
     */
    public function toggleAvailability(Property $property)
    {
        $this->authorize('update', $property);

        $property->update([
            'is_available' => !$property->is_available
        ]);

        return redirect()->back()->with('success', 'Disponibilité mise à jour');
    }

    /**
     * Mark property as sold/rented.
     */
    public function markAsSold(Request $request, Property $property)
    {
        $this->authorize('update', $property);

        $validated = $request->validate([
            'transaction_type' => 'required|in:sold,rented',
            'transaction_date' => 'required|date',
            'transaction_price' => 'required|integer|min:0',
        ]);

        $property->update([
            'status' => $validated['transaction_type'],
            'transaction_date' => $validated['transaction_date'],
            'transaction_price' => $validated['transaction_price'],
            'is_available' => false,
        ]);

        return redirect()->back()->with('success', 'Annonce marquée comme ' . 
            ($validated['transaction_type'] === 'sold' ? 'vendue' : 'louée'));
    }

    /**
     * Archive a property.
     */
    public function archive(Property $property)
    {
        $this->authorize('update', $property);

        $property->update([
            'status' => 'archived',
            'is_available' => false,
            'published_at' => null,
        ]);

        return redirect()->back()->with('success', 'Annonce archivée');
    }

    /**
     * Get property statistics for owner.
     */
    public function stats()
    {
        $owner = Auth::user();
        
        $stats = [
            'total_properties' => $owner->properties()->count(),
            'draft' => $owner->properties()->where('status', 'draft')->count(),
            'pending_validation' => $owner->properties()->where('status', 'pending_validation')->count(),
            'validated' => $owner->properties()->where('status', 'validated')->count(),
            'published' => $owner->properties()->where('status', 'published')->count(),
            'reserved' => $owner->properties()->where('status', 'reserved')->count(),
            'sold' => $owner->properties()->where('status', 'sold')->count(),
            'rented' => $owner->properties()->where('status', 'rented')->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Detect document type from filename.
     */
    private function detectDocumentType(string $filename): string
    {
        $filename = strtolower($filename);
        
        if (strpos($filename, 'titre') !== false || strpos($filename, 'foncier') !== false) {
            return 'title_deed';
        }
        
        if (strpos($filename, 'cni') !== false || strpos($filename, 'carte') !== false) {
            return 'id_card';
        }
        
        if (strpos($filename, 'plan') !== false || strpos($filename, 'cadastral') !== false) {
            return 'cadastral_plan';
        }
        
        return 'other';
    }

    /**
     * Send validation notification to legal advisor.
     */
    private function sendValidationNotification(Property $property): void
    {
        // TODO: Implement notification system
        // Send email/SMS to legal advisor
        // Create notification in database
        // Log the submission
    }
}
