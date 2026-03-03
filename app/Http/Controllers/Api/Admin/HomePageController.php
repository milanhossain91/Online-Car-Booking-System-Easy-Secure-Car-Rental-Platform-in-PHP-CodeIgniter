<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomePage;
use App\Models\HomePageChild;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class HomePageController extends Controller
{
    /**
     * Reusable admin check
     */
    private function authorizeAdmin()
    {
        if (!auth()->user()->isAdmin()) {
            abort(response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403));
        }
    }

    public function index()
    {
        $this->authorizeAdmin();

        $homePages = HomePage::all();
        return response()->json($homePages);
    }

    public function show($id)
    {
        $this->authorizeAdmin();

        $homePage = HomePage::with('children')->find($id);

        if (!$homePage) {
            return response()->json(['status' => 'error', 'message' => 'Home Page not found'], 404);
        }

        $languages = Language::getActiveLanguages();

        return response()->json([
            'status'    => 'success',
            'homePage'  => $homePage,
            'languages' => $languages,
        ]);
    }

    /**
     * Public endpoint — no admin check needed
     */
    public function showPublic(Request $request, $id)
{
    $languageId = $request->query('language_id', 1); 
    $homePage = HomePage::find($id);

    if (!$homePage) {
        return response()->json(['status' => 'error', 'message' => 'Home Page not found'], 404);
    }

    try {
        $request->validate([
            'language_id' => ['sometimes', 'integer', 'exists:languages,id'],
        ]);
    } catch (ValidationException $e) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Validation failed.',
            'errors'  => $e->errors(),
        ], 422);
    }

    $homePage->load(['children' => function ($query) use ($languageId) {
        $query->where('language_id', $languageId)
              ->select('home_page_id', 'language_id', 'hero_title', 'hero_description');
    }]);

    $child = $homePage->children->first();

    return response()->json([
        // 'status' => 'success',
        // 'data'   => [
            'hero_title'       => $child->hero_title ?? null,
            'hero_description' => $child->hero_description ?? null,
            'hero_image'       => $homePage->hero_image,
        // ],
    ]);
}
    public function store(Request $request)
    {
        $this->authorizeAdmin();

        try {
            $validated = $request->validate([
                'hero_title'       => ['required', 'string', 'max:255'],
                'hero_image'       => ['nullable', 'image', 'mimes:jpg,png,jpeg,webp', 'max:2048'],
                'hero_description' => ['nullable', 'string'],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            if ($request->hasFile('hero_image')) {
                $validated['hero_image'] = $request->file('hero_image')
                    ->store('home', 'public');
            }

            $homePage = HomePage::create($validated);

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Home Page created successfully.',
                'data'    => $homePage,
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to create Home Page.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();

        DB::beginTransaction();
        try {
            $homePage = HomePage::find($id);

            if (!$homePage) {
                return response()->json(['status' => 'error', 'message' => 'Home Page not found'], 404);
            }

            // Handle image upload
            if ($request->hasFile('hero_image')) {
                try {
                    $request->validate([
                        'hero_image' => ['nullable', 'image', 'mimes:jpg,png,jpeg,webp', 'max:2048'],
                    ]);
                } catch (ValidationException $e) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Validation failed.',
                        'errors'  => $e->errors(),
                    ], 422);
                }

                // Delete old image if exists
                if ($homePage->hero_image && Storage::disk('public')->exists($homePage->hero_image)) {
                    Storage::disk('public')->delete($homePage->hero_image);
                }

                $homePage->update([
                    'hero_image' => $request->file('hero_image')->store('home', 'public'),
                ]);
            }

            // Handle language-specific child update
            $child = null;
            if ($request->has('language_id')) {
                try {
                    $validated = $request->validate([
                        'hero_title'       => ['required', 'string', 'max:255'],
                        'hero_description' => ['required', 'string'],
                        'language_id'      => ['required', 'exists:languages,id'],
                    ]);
                } catch (ValidationException $e) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Validation failed.',
                        'errors'  => $e->errors(),
                    ], 422);
                }

                $child = HomePageChild::updateOrCreate(
                    [
                        'home_page_id' => $id,
                        'language_id'  => $validated['language_id'],
                    ],
                    [
                        'hero_title'       => $validated['hero_title'],
                        'hero_description' => $validated['hero_description'],
                    ]
                );
            }

            DB::commit();

            $homePage->refresh(); // ensure latest data after updates
            $homePage->child = $child;

            return response()->json([
                'status'  => 'success',
                'message' => 'Home Page updated successfully.',
                'data'    => $homePage,
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'An error occurred while updating the Home Page.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        $this->authorizeAdmin();

        DB::beginTransaction();
        try {
            $homePage = HomePage::find($id);

            if (!$homePage) {
                return response()->json(['status' => 'error', 'message' => 'Home Page not found'], 404);
            }

            // Delete associated image if exists
            if ($homePage->hero_image && Storage::disk('public')->exists($homePage->hero_image)) {
                Storage::disk('public')->delete($homePage->hero_image);
            }

            $homePage->delete();

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Deleted successfully.',
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete Home Page.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}