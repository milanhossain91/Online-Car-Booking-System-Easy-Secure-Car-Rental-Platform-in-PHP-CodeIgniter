<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SeoController extends Controller
{
    private const PAGE_MODELS = [
        'home'                => \App\Models\HomePage::class,
        'popular_destination' => \App\Models\PopularDestination::class,
        'best_deal'           => \App\Models\BestDeal::class,
        'contact_page'        => \App\Models\ContactPage::class,
    ];

    public function show($page)
    {

        if (!isset(self::PAGE_MODELS[$page])) {
            return response()->json(['success' => false, 'message' => 'Page not found'], 404);
        }

        $seo = Seo::where('object_model', self::PAGE_MODELS[$page])
                  ->where('object_id', 1)
                  ->first();

        if (!$seo) {
            return response()->json(['success' => false, 'message' => 'SEO not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $seo]);
    }

    /**
     * STORE SEO
     */
    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validator = Validator::make($request->all(), [
            'page' => 'required|in:home,popular_destination,best_deal,contact_page',

            'seo_title' => 'nullable|string|max:255',
            'seo_index' => 'nullable|boolean',
            'seo_keyword' => 'nullable|string',
            'seo_description' => 'nullable|string',
            'canonical_url' => 'nullable|string|max:500',
            'meta_json' => 'nullable|array',
            'seo_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // Upload image
        if ($request->hasFile('seo_image')) {
            $data['seo_image'] = $request->file('seo_image')->store('seo', 'public');
        }

        Seo::create([
            'object_model'   => self::PAGE_MODELS[$data['page']],
            'object_id'      => 1,
            'seo_title'      => $data['seo_title'] ?? null,
            'seo_index'      => $data['seo_index'] ?? true,
            'seo_keyword'    => $data['seo_keyword'] ?? null,
            'seo_description'=> $data['seo_description'] ?? null,
            'canonical_url'  => $data['canonical_url'] ?? null,
            'meta_json'      => $data['meta_json'] ?? null,
            'seo_image'      => $data['seo_image'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'SEO created successfully'
        ], 201);
    }

    /**
     * UPDATE SEO
     */
    public function update(Request $request)
    {
        // dd('d');
        $this->authorizeAdmin();

        $validator = Validator::make($request->all(), [
            'page' => 'required|in:home,popular_destination,best_deal,contact_page',
            'seo_title' => 'nullable|string|max:255',
            'seo_index' => 'nullable|boolean',
            'seo_keyword' => 'nullable|string',
            'seo_description' => 'nullable|string',
            'canonical_url' => 'nullable|string|max:500',
            'meta_json' => 'nullable|array',
            'seo_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $model = self::PAGE_MODELS[$data['page']];

        $seo = Seo::where('object_model', $model)
                  ->where('object_id', 1)
                  ->first();
        // dd($seo);
        // Replace image
        if ($request->hasFile('seo_image')) {
            if ($seo && $seo->seo_image && Storage::disk('public')->exists($seo->seo_image)) {
                Storage::disk('public')->delete($seo->seo_image);
            }

            $data['seo_image'] = $request->file('seo_image')->store('seo', 'public');
        }

        Seo::updateOrCreate(
            [
                'object_model' => $model,
                'object_id' => 1,
            ],
            [
                'seo_title'       => $data['seo_title'] ?? null,
                'seo_index'       => $data['seo_index'] ?? true,
                'seo_keyword'     => $data['seo_keyword'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'canonical_url'   => $data['canonical_url'] ?? null,
                'meta_json'       => $data['meta_json'] ?? null,
                'seo_image'       => $data['seo_image'] ?? ($seo->seo_image ?? null),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'SEO updated successfully'
        ]);
    }

    private function authorizeAdmin()
    {
        $user = Auth::user();

        if (!$user || $user->user_type !== 3) {
            abort(403, 'Unauthorized');
        }
    }
}
