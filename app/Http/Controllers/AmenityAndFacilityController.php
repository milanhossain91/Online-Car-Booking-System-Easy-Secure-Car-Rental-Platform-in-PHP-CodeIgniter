<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AmenityAndFacility;
use App\Models\AmenityAndFacilityType;
use Illuminate\Support\Facades\Storage;

class AmenityAndFacilityController extends Controller
{
    // ✅ List
    public function index()
    {
        $data = AmenityAndFacility::latest()->paginate(10);

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }
	
	public function amenityAndFacilityType()
    {
        $data = AmenityAndFacilityType::all();

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    // ✅ Store with Image Upload
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:125',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'amenity_and_facility_type_id' => 'nullable|integer',
        ]);

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('amenities', 'public');
        }

        $data = AmenityAndFacility::create([
            'name' => $request->name,
            'image' => $imagePath,
            'status' => $request->status ?? 1,
            'amenity_and_facility_type_id' => $request->amenity_and_facility_type_id,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Created Successfully',
            'data' => $data
        ], 201);
    }

    // ✅ Show
    public function show($id)
    {
        $data = AmenityAndFacility::find($id);

        if (!$data) {
            return response()->json([
                'status' => false,
                'message' => 'Record Not Found'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    // ✅ Update with Image Replace
    public function update(Request $request, $id)
    {
        $data = AmenityAndFacility::find($id);

        if (!$data) {
            return response()->json([
                'status' => false,
                'message' => 'Record Not Found'
            ], 404);
        }

        $request->validate([
            'name' => 'required|string|max:125',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'amenity_and_facility_type_id' => 'nullable|integer',
        ]);

        // Replace Image
        if ($request->hasFile('image')) {

            // Delete Old Image
            if ($data->image && Storage::disk('public')->exists($data->image)) {
                Storage::disk('public')->delete($data->image);
            }

            $imagePath = $request->file('image')
                ->store('amenities', 'public');

            $data->image = $imagePath;
        }

        $data->update([
            'name' => $request->name,
            'status' => $request->status ?? $data->status,
            'amenity_and_facility_type_id' => $request->amenity_and_facility_type_id,
            'updated_by' => auth()->id(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Updated Successfully',
            'data' => $data
        ]);
    }

    // ✅ Soft Delete with Image Remove
    public function destroy($id)
    {
        $data = AmenityAndFacility::find($id);

        if (!$data) {
            return response()->json([
                'status' => false,
                'message' => 'Record Not Found'
            ], 404);
        }

        // Delete Image
        if ($data->image && Storage::disk('public')->exists($data->image)) {
            Storage::disk('public')->delete($data->image);
        }

        $data->update([
            'deleted_by' => auth()->id(),
        ]);

        $data->delete();

        return response()->json([
            'status' => true,
            'message' => 'Deleted Successfully'
        ]);
    }
}