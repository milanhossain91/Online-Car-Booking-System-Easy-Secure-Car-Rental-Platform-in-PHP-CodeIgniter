<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class BlogTagController extends Controller
{
    // Display all tags
    public function index()
    {

        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }
        $tags = BlogTag::all();

        return response()->json([
            'success' => true,
            'message' => 'Tags retrieved successfully',
            'data' => $tags
        ]);
    }

    // Store a new tag
    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }

        try {
            $request->validate([
                'name' => 'required|string|unique:blog_tags,name',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $tag = BlogTag::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tag created successfully',
            'data' => $tag
        ], 201);
    }

    // Show a single tag
    public function show($id)
    {

        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }
        $tag = BlogTag::find($id);

        if (!$tag) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Tag retrieved successfully',
            'data' => $tag
        ]);
    }

    // Update a tag
    public function update(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }

        $tag = BlogTag::find($id);

        if (!$tag) {
            return $this->notFound();
        }

        try {
            $request->validate([
                'name' => 'required|string|unique:blog_tags,name,' . $tag->id,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $tag->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tag updated successfully',
            'data' => $tag
        ]);
    }

    // Delete a tag
    public function destroy($id)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }

        $tag = BlogTag::find($id);

        if (!$tag) {
            return $this->notFound();
        }

        $tag->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tag deleted successfully'
        ]);
    }

    // Helper methods
    private function unauthenticated()
    {
        return response()->json([
            'success' => false,
            'message' => 'You are not authenticated'
        ], 403);
    }

    private function unauthorized()
    {
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized'
        ], 403);
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Tag not found'
        ], 404);
    }
        public function indexPublic()
    {


        $tags = BlogTag::all();

        return response()->json([
            'success' => true,
            'message' => 'Tags retrieved successfully',
            'data' => $tags
        ]);
    }
}
