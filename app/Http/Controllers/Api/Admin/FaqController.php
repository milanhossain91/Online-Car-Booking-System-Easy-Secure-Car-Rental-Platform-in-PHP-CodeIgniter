<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FaqDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FaqController extends Controller
{
    // List all FAQs with questions
   public function index()
{
    $faqs = Faq::with([
        'seo',
        'details' => function ($q) {
            $q->where('status', true);
        }
    ])->latest()->get();

    return response()->json([
        'success' => true,
        'data' => $faqs
    ]);
}

public function show($id)
{
    $faq = Faq::with([
        'seo',
        'details' => function ($q) {
            $q->where('status', true);
        }
    ])->find($id); // safer than where()->latest()->first() for primary key

    if (!$faq) {
        return response()->json([
            'success' => false,
            'message' => 'FAQ not found'
        ], 404);
    }

    return response()->json([
        'success' => true,
        'data' => $faq
    ]);
}

public function showFaqs()
{
    $faq = Faq::with([
        'seo',
        'details' => function ($q) {
            $q->where('status', true)->with('category');
        }
    ])->find(1); // singleton FAQ page

    if (!$faq) {
        return response()->json([
            'success' => false,
            'message' => 'FAQ not found'
        ], 404);
    }

    return response()->json([
        'success' => true,
        'data' => $faq
    ]);
}


    // Store FAQ category
    public function store(Request $request)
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

        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
            'description' => 'nullable|string',

            // SEO
            'seo' => 'nullable|array',
            'seo.seo_title' => 'nullable|string|max:255',
            'seo.seo_index' => 'nullable|boolean',
            'seo.seo_keyword' => 'nullable|string',
            'seo.seo_description' => 'nullable|string',
            'seo.seo_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'seo.canonical_url' => 'nullable|string|max:500',
            'seo.meta_json' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        /*
        |--------------------------------------------------------------------------
        | SEO IMAGE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('seo.seo_image')) {
            $file = $request->file('seo.seo_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('seo', $filename, 'public');

            $data['seo']['seo_image'] = $path;
        }

        // Create FAQ
        $faq = Faq::create(collect($data)->except('seo')->all());

        // Create SEO
        if (!empty($data['seo'])) {
            $faq->seo()->create($data['seo']);
        }

        return response()->json([
            'success' => true,
            'message' => 'FAQ created successfully',
            'data' => $faq->load('seo')
        ], 201);
    }

    /**
     * Update FAQ
     */
    public function update(Request $request, $id)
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

        $faq = Faq::findOrFail($id);
        // dd($request->all());

        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
            'description' => 'nullable|string',

            // SEO
            'seo' => 'nullable|array',
            'seo.seo_title' => 'nullable|string|max:255',
            'seo.seo_index' => 'nullable|boolean',
            'seo.seo_keyword' => 'nullable|string',
            'seo.seo_description' => 'nullable|string',
            'seo.seo_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'seo.canonical_url' => 'nullable|string|max:500',
            'seo.meta_json' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        /*
        |--------------------------------------------------------------------------
        | SEO IMAGE UPDATE
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('seo.seo_image')) {

            // Delete old SEO image
            if ($faq->seo && $faq->seo->seo_image && Storage::disk('public')->exists($faq->seo->seo_image)) {
                Storage::disk('public')->delete($faq->seo->seo_image);
            }

            $file = $request->file('seo.seo_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('seo', $filename, 'public');

            $data['seo']['seo_image'] = $path;
        }

        // Update FAQ
        $faq->update(collect($data)->except('seo')->all());

        // Update or Create SEO
        if (!empty($data['seo'])) {
            if ($faq->seo) {
                $faq->seo()->update($data['seo']);
            } else {
                $faq->seo()->create($data['seo']);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'FAQ updated successfully',
            'data' => $faq->load('seo')
        ]);
    }

    // Store FAQ question
    public function storeDetail(Request $request)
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
            'faq_id' => 'required|exists:faqs,id',
            'question' => 'required|string',
            'answer' => 'required|string',
            'category_id' => 'required|integer',
            'status' => 'boolean'
        ]);

        return FaqDetail::create($request->all());
    }


    public function updateDetail(Request $request, $id)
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
        $faq = FaqDetail::findOrFail($id);

        $faq->update($request->only('question', 'answer', 'status','category_id'));

        return response()->json(['message' => 'Updated successfully']);
    }

    // Delete FAQ detail
    public function destroyDetail($id)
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
        FaqDetail::findOrFail($id)->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }
    // public function bulkUpsert(Request $request)
    // {
    //     $request->validate([
    //         'faq_id' => 'required|exists:faqs,id',
    //         'items' => 'required|array',
    //     ]);

    //     $now = now();

    //     $data = collect($request->items)->map(function ($item) use ($request, $now) {
    //         return [
    //             'id' => $item['id'] ?? null,
    //             'faq_id' => $request->faq_id,
    //             'question' => $item['question'],
    //             'answer' => $item['answer'],
    //             'status' => $item['status'] ?? true,
    //             'updated_at' => $now,
    //             'created_at' => $now,
    //         ];
    //     })->toArray();

    //     FaqDetail::upsert(
    //         $data,
    //         ['id'], // unique key
    //         ['question', 'answer', 'status', 'updated_at']
    //     );

    //     return response()->json([
    //         'message' => 'Bulk insert/update successful'
    //     ]);
    // }


    public function ShowFaqCategory()
    {
        // dd('gdfg');
        return FaqCategory::all();
    }
    public function storeFaqCategory(Request $request)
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
            'title' => 'required|string',
            'status' => 'nullable|string'
        ]);
        // dd($request->all());

        return FaqCategory::create($request->only('title', 'status'));
    }
    public function updateFaqCategory(Request $request, $id)
    {
        // dd('kk');
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 401);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }



        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'status' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }


        $category = FaqCategory::findOrFail($id);


        $category->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'FAQ category updated successfully',
            'data' => $category
        ]);
    }
    public function deleteFaqCategory($id)
    {
        // dd('k');
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 401);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }

        $category = FaqCategory::where('id',$id)->get();
        // dd($category);
        if ($category->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'FAQ category not found'
            ], 404);
        }


        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'FAQ category deleted successfully'
        ]);
    }

}
