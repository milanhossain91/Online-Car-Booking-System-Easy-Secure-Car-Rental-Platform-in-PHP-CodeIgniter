<?php
namespace App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Controller;

use App\Models\BlogPage;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\select;

class BlogPageController extends Controller
{
    // ─── Auth Check Helper ────────────────────────────────────────

    private function authorizeAdmin()
    {
        $user = Auth::user();
        if (!$user || $user->user_type !== 3) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        return null;
    }

    // ─── Translation Validation Rules ─────────────────────────────

    private function translationRules(): array
    {
        return [
            'translations'                  => 'required|array|min:1',
            'translations.*.language_id'    => 'required|integer|exists:languages,id',
            'translations.*.title'          => 'required|string|max:255',
            'translations.*.description'    => 'nullable|string',
            'translations.*.details'        => 'nullable|array',
        ];
    }

    /**
     * INDEX
     */
    public function index()
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $pages = BlogPage::with(['translations', 'seo'])->latest()->get();

        return response()->json([
            'success' => true,
            'data'    => $pages
        ]);
    }

    /**
     * SHOW
     */
    public function show($id)
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $page = BlogPage::with(['translations', 'seo'])->select('id')->findOrFail($id);
        $languages = Language::getActiveLanguages()->select('id', 'code', 'name');

        return response()->json([
            'success' => true,
            'data'    => $page,
            'languages' => $languages
        ]);
    }

    /**
     * STORE
     */
    public function store(Request $request)
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $validator = Validator::make($request->all(), [
            ...$this->translationRules(),

            // SEO
            'seo'                   => 'nullable|array',
            'seo.seo_title'         => 'nullable|string|max:255',
            'seo.seo_index'         => 'nullable|boolean',
            'seo.seo_keyword'       => 'nullable|string',
            'seo.seo_description'   => 'nullable|string',
            'seo.seo_image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'seo.canonical_url'     => 'nullable|string|max:500',
            'seo.meta_json'         => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        /* SEO IMAGE */
        if ($request->hasFile('seo.seo_image')) {
            $data['seo']['seo_image'] = $request->file('seo.seo_image')
                ->store('seo', 'public');
        }

        // BlogPage itself has no direct columns now, translations hold the content
        $page = BlogPage::create([]);

        // Store translations
        foreach ($data['translations'] as $translation) {
            $page->setTranslation($translation['language_id'], [
                'title'       => $translation['title'],
                'description' => $translation['description'] ?? null,
                'details'     => $translation['details'] ?? null,
            ]);
        }

        // Store SEO
        if (!empty($data['seo'])) {
            $page->seo()->create($data['seo']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Blog page created',
            'data'    => $page->load(['translations', 'seo'])
        ], 201);
    }

    /**
     * UPDATE
     */
    public function update(Request $request, $id)
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $page = BlogPage::with(['translations', 'seo'])->findOrFail($id);

        $validator = Validator::make($request->all(), [
            ...$this->translationRules(),

            // SEO
            'seo'                   => 'nullable|array',
            'seo.seo_title'         => 'nullable|string|max:255',
            'seo.seo_index'         => 'nullable|boolean',
            'seo.seo_keyword'       => 'nullable|string',
            'seo.seo_description'   => 'nullable|string',
            'seo.seo_image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5048',
            'seo.canonical_url'     => 'nullable|string|max:500',
            'seo.meta_json'         => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        /* SEO IMAGE UPDATE */
        if ($request->hasFile('seo.seo_image')) {
            if ($page->seo?->seo_image && Storage::disk('public')->exists($page->seo->seo_image)) {
                Storage::disk('public')->delete($page->seo->seo_image);
            }
            $data['seo']['seo_image'] = $request->file('seo.seo_image')
                ->store('seo', 'public');
        }

        // Update translations (updateOrCreate per language_id)
        foreach ($data['translations'] as $translation) {
            $page->setTranslation($translation['language_id'], [
                'title'       => $translation['title'],
                'description' => $translation['description'] ?? null,
                'details'     => $translation['details'] ?? null,
            ]);
        }

        // Update SEO
        if (!empty($data['seo'])) {
            $page->seo
                ? $page->seo()->update($data['seo'])
                : $page->seo()->create($data['seo']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Blog page updated',
            'data'    => $page->load(['translations', 'seo'])
        ]);
    }

    /**
     * DELETE
     */
    public function destroy($id)
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $page = BlogPage::with(['translations', 'seo'])->findOrFail($id);

        // Delete SEO image
        if ($page->seo?->seo_image) {
            Storage::disk('public')->delete($page->seo->seo_image);
            $page->seo()->delete();
        }

        // Translations are deleted automatically via cascadeOnDelete on the FK
        $page->delete();

        return response()->json([
            'success' => true,
            'message' => 'Blog page deleted'
        ]);
    }
    public function showPublic(Request $request, $id)
    {
        $languageId = $request->query('language_id');

        $page = BlogPage::with(['seo'])->findOrFail($id);

        $translation = $page->translations()
            ->when($languageId, fn($q) => $q->where('language_id', $languageId))
            ->first();

        if (!$translation && $languageId) {
            $translation = $page->translations()->first();
        }

        if (!$translation) {
            return response()->json([
                'success' => false,
                'message' => 'No translation available for this blog page.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'          => $page->id,
                'title'       => $translation->title,
                'description' => $translation->description,
                'details'     => $translation->details,
                'language_id' => $translation->language_id,
                'seo'         => $page->seo,
                'created_at'  => $page->created_at,
                'updated_at'  => $page->updated_at,
            ]
        ]);
    }
}