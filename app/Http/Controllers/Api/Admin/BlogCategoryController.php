<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class BlogCategoryController extends Controller
{
    // Display all categories
    public function index()
    {
         $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }
        $categories = BlogCategory::all();

        return response()->json([
            'success' => true,
            'message' => 'Categories retrieved successfully',
            'data' => $categories
        ]);
    }

    // Store a new category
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
                'name' => 'required|string|unique:blog_categories,name',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $category = BlogCategory::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully',
            'data' => $category
        ], 201);
    }

    // Show a single category
    public function show($id)
    {
         $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }
        $category = BlogCategory::find($id);

        if (!$category) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Category retrieved successfully',
            'data' => $category
        ]);
    }

    // Update a category
    public function update(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }

        $category = BlogCategory::find($id);

        if (!$category) {
            return $this->notFound();
        }

        try {
            $request->validate([
                'name' => 'required|string|unique:blog_categories,name,' . $category->id,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $category->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully',
            'data' => $category
        ]);
    }

    // Delete a category
    public function destroy($id)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->unauthenticated();
        }

        if ($user->user_type !== 3) {
            return $this->unauthorized();
        }

        $category = BlogCategory::find($id);

        if (!$category) {
            return $this->notFound();
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully'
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
            'message' => 'Category not found'
        ], 404);
    }
    public function indexPublic()
    {

        $categories = BlogCategory::all();

        return response()->json([
            'success' => true,
            'message' => 'Categories retrieved successfully',
            'data' => $categories
        ]);
    }
}
