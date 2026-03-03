<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PropertyReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PropertyReviewController extends Controller
{
    // List reviews for a property
    public function index($property)
    {
        $reviews = PropertyReview::with('user')
            ->where('property_id', $property) // use parameter
            ->orderBy('created_at', 'DESC')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $reviews
        ]);
    }

    public function allReviews()
    {
        $reviews = PropertyReview::with('user', 'property')
             ->whereHas('property', function ($q) {
                    $q->where('created_by', auth()->id());
                })
            ->orderBy('created_at', 'DESC')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $reviews
        ]);
    }


    // Add a review
    public function store(Request $request)
    {
        $userId = Auth::id();

        $request->validate([
            'property_id' => 'required|exists:properties,id',
            'rating'      => 'required|integer|min:1|max:5',
            'review'      => 'nullable|string',
        ]);

        // 🔒 Prevent duplicate review by same user for same property
        $alreadyReviewed = PropertyReview::where('property_id', $request->property_id)
            ->where('user_id', $userId)
            ->exists();

        if ($alreadyReviewed) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You have already reviewed this property.'
            ], 409); // Conflict
        }

        $review = PropertyReview::create([
            'property_id' => $request->property_id,
            'rating'      => $request->rating,
            'review'      => $request->review,
            'user_id'     => $userId,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Review added successfully.',
            'data'    => $review
        ], 201);
    }


    // Update a review
    public function update(Request $request, $id)
    {
        $review = PropertyReview::where('id', $id)
            ->where('user_id', Auth::id()) // user can only update own review
            ->firstOrFail();

        $validated = $request->validate([
            'rating' => 'sometimes|integer|min:1|max:5',
            'review' => 'nullable|string',
        ]);

        $review->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Review updated successfully.',
            'data' => $review
        ]);
    }

    // Delete a review
    public function destroy($id)
    {
        $review = PropertyReview::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $review->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Review deleted successfully.'
        ]);
    }
}
