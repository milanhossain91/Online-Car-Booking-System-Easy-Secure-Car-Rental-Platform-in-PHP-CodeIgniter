<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PropertyLocation;
use Illuminate\Http\Request;

class PropertyLocationController extends Controller
{
    /**
     * Display a listing with search.
     */
    public function index(Request $request)
    {
        $search = $request->search;

        $locations = PropertyLocation::with([
            'city' => function ($q) { $q->withTrashed(); },
            'country' => function ($q) { $q->withTrashed(); }
        ])
        ->when($search, function ($query) use ($search) {
            $query->where('name', 'LIKE', "%$search%")
                ->orWhereHas('city', function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%$search%");
                })
                ->orWhereHas('country', function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%$search%");
                });
        })
        ->orderBy('id', 'DESC')
        ->paginate(9);

        return response()->json([
            'status' => 'success',
            'data' => $locations
        ]);
    }


    /**
     * Store a new location.
     */
    public function store(Request $request)
    {
        // Validate request
        $validated = $request->validate([
            'name'       => 'required|string|max:255|unique:property_locations,name',
            'city_id'    => 'required|integer|exists:cities,id',
            'country_id' => 'required|integer|exists:countries,id',
            'image'      => 'nullable|image|mimes:jpg,png,jpeg,webp|max:2048',
            'details'    => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        // Upload image if exists
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('property_locations', 'public');
        }

        // Create location
        $location = PropertyLocation::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Property location created successfully.',
            'data'    => $location
        ], 201);
    }


    /**
     * Show a single location.
     */
    public function show($id)
    {
        $location = PropertyLocation::with(['city', 'country'])->find($id);

        if (!$location) {
            return response()->json([
                'status' => 'error',
                'message' => 'Location not found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $location
        ]);
    }

    /**
     * Update a location.
     */
    public function update(Request $request, $id)
    {
        $location = PropertyLocation::find($id);

        if (!$location) {
            return response()->json([
                'status' => 'error',
                'message' => 'Location not found'
            ], 404);
        }

        $validated = $request->validate([
            'name'       => 'sometimes|string|max:255',
            'city_id'    => 'sometimes|integer|exists:cities,id',
            'country_id' => 'sometimes|integer|exists:countries,id',
            'image'      => 'nullable|image|mimes:jpg,png,jpeg,webp|max:2048',
            'details'    => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('property_locations', 'public');
        }

        $location->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Location updated successfully.',
            'data'    => $location
        ]);
    }

    /**
     * Delete a location.
     */
    public function destroy($id)
    {
        $location = PropertyLocation::find($id);

        if (!$location) {
            return response()->json([
                'status' => 'error',
                'message' => 'Location not found'
            ], 404);
        }

        $location->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Location deleted successfully.'
        ]);
    }
}
