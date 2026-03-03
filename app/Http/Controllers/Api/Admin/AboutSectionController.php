<?php


namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\AboutPage;

use App\Models\AboutSection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AboutSectionController extends Controller
{
    // List all sections for a given About Page
    public function index($about_id)
    {
        $user = Auth::user();
        if(!$user){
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

        $sections = AboutSection::where('about_id', $about_id)->get();
        return response()->json($sections);
    }

    // Store a new section
    public function store(Request $request)
    {
        $user = Auth::user();
        if(!$user){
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

        $data = $request->only([
            'about_id',
            'section_name',
            'section_title',
            'section_description',
            'details_title',
            'details_description',
        ]);

        $section = AboutSection::create($data);
        return response()->json($section, 201);
    }

    // Update section partially
public function update(Request $request, $section_id)
{
     $user = Auth::user();
        if(!$user){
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

    $sections = AboutSection::where('section_id', $section_id)->get();

    if ($sections->isEmpty()) {
        return response()->json(['message' => 'Section not found'], 404);
    }

    // Update section-level fields for ALL rows in the section
    if ($request->hasAny(['section_name', 'section_title', 'section_description'])) {
        AboutSection::where('section_id', $section_id)->update(
            $request->only([
                'section_name',
                'section_title',
                'section_description','section_image'

            ])
        );
    }

 if ($request->hasFile('section_image')) {
        $file = $request->file('section_image');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('uploads/about_sections', $filename, 'public');

        // Optional: Delete old image from first section row
        $oldImage = $sections->first()->section_image;
        if ($oldImage && Storage::disk('public')->exists($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        // Update image for all rows in this section
        AboutSection::where('section_id', $section_id)->update([
            'section_image' => $path
        ]);
    }

    // Update individual feature rows
    if ($request->has('features')) {
        foreach ($request->features as $feature) {
            AboutSection::where('id', $feature['id'])
                ->where('section_id', $section_id)
                ->update([
                    'details_title' => $feature['details_title'] ?? null,
                    'details_description' => $feature['details_description'] ?? null,
                ]);
        }
    }

    return response()->json(['message' => 'Section updated successfully']);
}

    // Delete a section
    public function destroy($id)
    {
         $user = Auth::user();
        if(!$user){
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

        $section = AboutSection::findOrFail($id);
        $section->delete();

        return response()->json(['message' => 'Section deleted successfully']);
    }
public function storeMultiple(Request $request)
{
     $user = Auth::user();
        if(!$user){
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

    $request->validate([
        'about_id' => 'required|integer|exists:about_page,id',
        'section_name' => 'required|string',
        'section_title' => 'nullable|string',
        'section_description' => 'nullable|string',
        'features' => 'required|array|min:1',
        'features.*.details_title' => 'nullable|string',
        'features.*.details_description' => 'nullable|string',
    ]);

    $about_id = $request->about_id;


    $maxSectionId = AboutSection::where('about_id', $about_id)->max('section_id');


    $section_id = $maxSectionId ? $maxSectionId + 1 : 1;

    $rows = [];

    foreach ($request->features as $feature) {
        $rows[] = [
            'about_id' => $about_id,
            'section_id' => $section_id, // ✅ same for all features
            'section_name' => $request->section_name,
            'section_title' => $request->section_title,
            'section_description' => $request->section_description,
            'details_title' => $feature['details_title'] ?? null,
            'details_description' => $feature['details_description'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    AboutSection::insert($rows);

    return response()->json([
        'message' => 'Section features saved successfully',
        'section_id' => $section_id
    ], 201);
}

public function getSection()
{
    // Fetch AboutPage info (id=1)
    $about = AboutPage::with('seo')->find(1);

    if (!$about) {
        return response()->json([
            'success' => false,
            'message' => 'About page not found'
        ], 404);
    }

    // Fetch sections grouped by section_name
    $sections = AboutSection::all()
        ->groupBy('section_name')
        ->map(function ($items) {
            $first = $items->first();

            return [
                'section_id' => $first->section_id,
                'section_name' => $first->section_name,
                'section_title' => $first->section_title,
                'section_description' => $first->section_description,
                'section_image' => $first->section_image,
                'features' => $items->map(function ($item) {
                    return [
					    'id' => $item->id,
                        'details_title' => $item->details_title,
                        'details_description' => $item->details_description,
                    ];
                })->values(),
            ];
        })
        ->values();
        


    // Return both AboutPage info and sections in one JSON
    return response()->json([
        'success' => true,
        'about' => $about,
        'sections' => $sections
    ]);
}

}
