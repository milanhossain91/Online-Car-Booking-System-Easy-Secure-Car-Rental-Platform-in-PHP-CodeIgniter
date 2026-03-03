<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class OfferController extends Controller
{

    private function authorizeAdmin()
    {

        $user = Auth::user();

        if (!$user || $user->user_type !== 3) {
            return response()->json([
            'success' => false,
            'message' => 'Unauthorized access'
        ]);
        }
    }
    // 🔹 List all offers
    public function index()
    {
        $this->authorizeAdmin();
        return response()->json([
            'success' => true,
            'data' => Offer::orderBy('id', 'asc')->paginate(10)
        ]);
    }

    // 🔹 Store new offer
    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $validator = Validator::make($request->all(), [
            'title'      => 'required|string|max:255',
            'subtitle'   => 'nullable|string|max:255',
            'content'    => 'required|string',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        // ----------------------------------
        // Upload Photo
        // ----------------------------------
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('offers', 'public');
        }

        // ----------------------------------
        // Save Offer
        // ----------------------------------
        $offer = Offer::create([
            'title'      => $request->title,
            'subtitle'   => $request->subtitle,
            'content'    => $request->content,
            'photo_path' => $photoPath,
            'meta_title' => $request->meta_title,
            'meta_description' => $request->meta_description,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Offer created successfully',
            'data'    => $offer
        ], 201);
    }

    // 🔹 Show single offer
    public function show($id)
    {
        $this->authorizeAdmin();
        $offer = Offer::find($id);

        if (!$offer) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $offer
        ]);
    }

    // 🔹 Update offer
    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();
        $offer = Offer::findOrFail($id);

        // -----------------------------
        // Validation
        // -----------------------------
        $validator = Validator::make($request->all(), [
            'title'    => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'content'  => 'required|string',
            'photo'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status'   => 'required|in:0,1',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        // -----------------------------
        // Photo Update (Delete old one)
        // -----------------------------
        if ($request->hasFile('photo')) {

            // Delete old photo
            if ($offer->photo_path && Storage::disk('public')->exists($offer->photo_path)) {
                Storage::disk('public')->delete($offer->photo_path);
            }

            // Store new photo
            $offer->photo_path = $request->file('photo')->store('offers', 'public');
        }

        // -----------------------------
        // Update Offer
        // -----------------------------
        $offer->update([
            'title'    => $request->title,
            'subtitle' => $request->subtitle,
            'content'  => $request->content,
            'status'   => $request->status,
            'photo_path' => $offer->photo_path, // Ensure updated photo_path is saved
            'meta_title' => $request->meta_title,
            'meta_description' => $request->meta_description,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Offer updated successfully',
            'data'    => $offer
        ], 200);
    }


    // 🔹 Delete offer
    public function destroy($id)
    {
        $this->authorizeAdmin();
        $offer = Offer::find($id);

        if (!$offer) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found'
            ], 404);
        }

        // ----------------------------------
        // Delete Photo from Storage
        // ----------------------------------
        if ($offer->photo_path && Storage::disk('public')->exists($offer->photo_path)) {
            Storage::disk('public')->delete($offer->photo_path);
        }

        // ----------------------------------
        // Delete Offer Record
        // ----------------------------------
        $offer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Offer deleted successfully'
        ], 200);
    }
}
