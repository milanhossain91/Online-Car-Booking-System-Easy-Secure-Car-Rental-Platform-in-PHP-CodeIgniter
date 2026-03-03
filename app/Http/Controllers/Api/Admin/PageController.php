<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class PageController extends Controller
{
    // Private authorization function
    private function authorizeUser()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 403);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }

        return null;
    }

    // List all pages (admin)
    public function index()
    {
        if ($auth = $this->authorizeUser()) return $auth;

        $pages = Page::with('category')->get();

        return response()->json([
            'success' => true,
            'data' => $pages
        ]);
    }

    // Show single page (admin)
    public function show($id)
    {
        if ($auth = $this->authorizeUser()) return $auth;

        $page = Page::with('category')->find($id);

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $page
        ]);
    }

    // Create new page
    public function store(Request $request)
    {
        if ($auth = $this->authorizeUser()) return $auth;

        $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:pages,slug',
            'content' => 'nullable|string',
            'custom_class' => 'nullable|string',
            'script' => 'nullable|string',
            'feature_image' => 'nullable|image|max:2048',
            'category_id' => 'nullable|exists:blog_categories,id',
            'tags' => 'nullable|array',
            'tags.*' => 'nullable|exists:blog_tags,id',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keyword' => 'nullable|string',
            'status' => 'nullable|in:0,1'
        ]);

        $data = $request->all();

        // Auto-generate slug if not provided
        $data['slug'] = $data['slug'] ?? Str::slug($request->title);

        // Handle feature image upload
        if ($request->hasFile('feature_image')) {
            $data['feature_image'] = $request->file('feature_image')->store('pages', 'public');
        }

        $page = Page::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Page created successfully',
            // 'data' => $page
        ]);
    }

    // Update existing page
    public function update(Request $request, $id)
    {
        if ($auth = $this->authorizeUser()) return $auth;

        $page = Page::find($id);

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found'
            ], 404);
        }

        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|string|unique:pages,slug,'.$id,
            'content' => 'nullable|string',
            'custom_class' => 'nullable|string',
            'script' => 'nullable|string',
            'feature_image' => 'nullable|image|max:2048',
            'category_id' => 'nullable|exists:blog_categories,id',
            'tags' => 'nullable|array',
            'tags.*' => 'nullable|exists:blog_tags,id',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keyword' => 'nullable|string',
            'status' => 'nullable|in:0,1'
        ]);

        $data = $request->all();

        // Auto-generate slug if not provided but title is changed
        if (!isset($data['slug']) && isset($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        // Handle feature image upload
        if ($request->hasFile('feature_image')) {
            // Delete old image if exists
            if ($page->feature_image) {
                Storage::disk('public')->delete($page->feature_image);
            }

            $data['feature_image'] = $request->file('feature_image')->store('pages', 'public');
        }

        $page->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Page updated successfully',
            // 'data' => $page
        ]);
    }

    // Delete page
    public function destroy($id)
    {
        if ($auth = $this->authorizeUser()) return $auth;

        $page = Page::find($id);

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found'
            ], 404);
        }

        // Delete feature image if exists
        if ($page->feature_image) {
            Storage::disk('public')->delete($page->feature_image);
        }

        $page->delete();

        return response()->json([
            'success' => true,
            'message' => 'Page deleted successfully'
        ]);
    }

    // List all published pages (public)
    public function indexPublic()
    {
        $pages = Page::where('status', 1) // only published
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pages
        ]);
    }

    // Show a single published page by ID (public)
    public function showPublic($id)
    {
        $page = Page::where('id', $id)
            ->where('status', 1) // only published
            ->first();
        // $page = Page::with('category')
        //     ->where('id', $id)
        //     ->where('status', 1) // only published
        //     ->first();

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $page
        ]);
    }
}
