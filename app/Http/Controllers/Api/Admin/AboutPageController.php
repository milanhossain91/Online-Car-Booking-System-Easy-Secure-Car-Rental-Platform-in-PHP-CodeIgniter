<?php
namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AboutPage;
use App\Models\AboutSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AboutPageController extends Controller
{
    // ─── Storage Helpers ──────────────────────────────────────────

    private function storageUrl(?string $path): ?string
    {
        if (!$path) return null;
        return Storage::disk('public')->url($path);  // ✅ always disk('public')
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function uploadFile($file, string $folder): string
    {
        return $file->store($folder, 'public');  // ✅ centralized upload
    }

    // ─── Auth ─────────────────────────────────────────────────────

    private function authorizeAdmin()
    {
        $user = Auth::user();
        if (!$user || $user->user_type !== 3) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        return null;
    }

    // ─── Validation Rules ─────────────────────────────────────────

    private function validationRules(): array
    {
        return [
            'sections'                              => 'required|array|min:1',
            'sections.*.name'                       => 'required|string|max:255',
            'sections.*.image'                      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'sections.*.order'                      => 'nullable|integer',
            'sections.*.status'                     => 'nullable|boolean',

            'sections.*.details'                    => 'nullable|array',
            'sections.*.details.*.language_id'      => 'required|integer|exists:languages,id',
            'sections.*.details.*.key'              => 'required|string|max:255',
            'sections.*.details.*.value'            => 'nullable|string',
            'sections.*.details.*.image'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'sections.*.details.*.type'             => 'nullable|string|in:text,image,icon,url',
            'sections.*.details.*.order'            => 'nullable|integer',
            'sections.*.details.*.status'           => 'nullable|boolean',

            'seo'                   => 'nullable|array',
            'seo.seo_title'         => 'nullable|string|max:255',
            'seo.seo_index'         => 'nullable|boolean',
            'seo.seo_keyword'       => 'nullable|string',
            'seo.seo_description'   => 'nullable|string',
            'seo.seo_image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'seo.canonical_url'     => 'nullable|string|max:500',
            'seo.meta_json'         => 'nullable|array',
        ];
    }

    // ─── INDEX ────────────────────────────────────────────────────

    public function index()
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $pages = AboutPage::with(['sections.details.language', 'seo'])
            ->latest()
            ->get();

        return response()->json(['success' => true, 'data' => $pages]);
    }

    // ─── SHOW Admin ───────────────────────────────────────────────

    public function show()
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $page = AboutPage::with(['sections.details.language', 'seo'])
            ->select('id')
            ->findOrFail(1);

        return response()->json(['success' => true, 'data' => $page]);
    }

    // ─── SHOW PUBLIC ──────────────────────────────────────────────

    public function showPublic(Request $request)
    {
        $languageId = (int) $request->query('language_id', 1);

        $page = AboutPage::with([
            'sections'         => fn($q) => $q->where('status', true)->orderBy('order'),
            'sections.details' => fn($q) => $q->whereIn('language_id', [$languageId, 1])
                                              ->where('status', true)
                                              ->orderBy('order'),
            'seo'
        ])->findOrFail(1);

        $formatted = $page->sections->map(function ($section) use ($languageId) {

            $details = $section->details
                ->filter(fn($d) => $d->language_id === $languageId)
                ->whenEmpty(fn($c) => $section->details->filter(fn($d) => $d->language_id === 1))
                ->keyBy('key')
                ->map(fn($d) => [
                    'key'   => $d->key,
                    'value' => $d->type === 'image'
                        ? $this->storageUrl($d->value)  // ✅ fixed
                        : $d->value,
                    'type'  => $d->type,
                    'order' => $d->order,
                ])->values();

            return [
                'name'    => $section->name,
                'order'   => $section->order,
                'image'   => $this->storageUrl($section->image),  // ✅ fixed
                'details' => $details,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'id'       => $page->id,
                'sections' => $formatted,
                'seo'      => $page->seo,
            ]
        ]);
    }

    // ─── STORE ────────────────────────────────────────────────────

    public function store(Request $request)
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $validator = Validator::make($request->all(), $this->validationRules());
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('seo.seo_image')) {
            $data['seo']['seo_image'] = $this->uploadFile(
                $request->file('seo.seo_image'), 'seo'
            );
        }

        DB::beginTransaction();
        try {
            $page = AboutPage::firstOrCreate(['id' => 1]);

            foreach ($data['sections'] as $sectionIndex => $sectionData) {

                $sectionImage = null;
//                 dd([
//     'hasFile_dot'     => $request->hasFile("sections.0.image"),
//     'hasFile_bracket' => $request->hasFile("sections[0][image]"),
//     'file_dot'        => $request->file("sections.0.image"),
//     'allFiles'        => $request->allFiles(),
// ]);
                if ($request->hasFile("sections.{$sectionIndex}.image")) {
                    $sectionImage = $this->uploadFile(
                        $request->file("sections.{$sectionIndex}.image"),
                        'about/sections'
                    );
                }
                $section = $page->sections()->create([
                    'name'   => $sectionData['name'],
                    'image'  => $sectionImage,
                    'order'  => $sectionData['order'] ?? 0,
                    'status' => $sectionData['status'] ?? true,
                ]);

                foreach ($sectionData['details'] ?? [] as $detailIndex => $detail) {
                    $value = $detail['value'] ?? null;

                    if ($request->hasFile("sections.{$sectionIndex}.details.{$detailIndex}.image")) {
                        $value = $this->uploadFile(
                            $request->file("sections.{$sectionIndex}.details.{$detailIndex}.image"),
                            'about/details'
                        );
                    }

                    $section->details()->create([
                        'language_id' => $detail['language_id'],
                        'key'         => $detail['key'],
                        'value'       => $value,
                        'type'        => $detail['type'] ?? 'text',
                        'order'       => $detail['order'] ?? 0,
                        'status'      => $detail['status'] ?? true,
                    ]);
                }
            }

            if (!empty($data['seo'])) {
                $page->seo
                    ? $page->seo()->update($data['seo'])
                    : $page->seo()->create($data['seo']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'About page created',
                'data'    => $page->load(['sections.details.language', 'seo'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ─── UPDATE ───────────────────────────────────────────────────

   public function update(Request $request)
{
    if ($error = $this->authorizeAdmin()) return $error;

    $page = AboutPage::with(['sections.details', 'seo'])->findOrFail(1);

    $validator = Validator::make($request->all(), $this->validationRules());
    if ($validator->fails()) {
        return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
    }

    $data = $validator->validated();

    if ($request->hasFile('seo.seo_image')) {
        $this->deleteImage($page->seo?->seo_image);
        $data['seo']['seo_image'] = $this->uploadFile(
            $request->file('seo.seo_image'), 'seo'
        );
    }

    DB::beginTransaction();
    try {
        foreach ($data['sections'] as $sectionIndex => $sectionData) {
            $existingSection = $page->sections->firstWhere('name', $sectionData['name']);

            // ✅ Handle section image
            $sectionImage = $existingSection?->image; // keep old by default
            if ($request->hasFile("sections.{$sectionIndex}.image")) {
                $this->deleteImage($existingSection?->image); // delete old
                $sectionImage = $this->uploadFile(
                    $request->file("sections.{$sectionIndex}.image"),
                    'about/sections'
                );
            }

            $section = $page->sections()->updateOrCreate(
                ['name'  => $sectionData['name']],
                [
                    'image'  => $sectionImage,
                    'order'  => $sectionData['order'] ?? 0,
                    'status' => $sectionData['status'] ?? true,
                ]
            );

            // ✅ Handle details
            foreach ($sectionData['details'] ?? [] as $detailIndex => $detail) {
                $value = $detail['value'] ?? null;

                if ($request->hasFile("sections.{$sectionIndex}.details.{$detailIndex}.image")) {
                    // Delete old image
                    $oldDetail = $existingSection?->details
                        ->where('language_id', $detail['language_id'])
                        ->firstWhere('key', $detail['key']);
                    $this->deleteImage($oldDetail?->value);

                    $value = $this->uploadFile(
                        $request->file("sections.{$sectionIndex}.details.{$detailIndex}.image"),
                        'about/details'
                    );
                } else {
                    // No new image — keep existing if type is image and value is empty
                    if (($detail['type'] ?? 'text') === 'image' && empty($value)) {
                        $oldDetail = $existingSection?->details
                            ->where('language_id', $detail['language_id'])
                            ->firstWhere('key', $detail['key']);
                        $value = $oldDetail?->value;
                    }
                }

                $section->details()->updateOrCreate(
                    [
                        'language_id' => $detail['language_id'],
                        'key'         => $detail['key'],
                    ],
                    [
                        'value'  => $value,
                        'type'   => $detail['type'] ?? 'text',
                        'order'  => $detail['order'] ?? 0,
                        'status' => $detail['status'] ?? true,
                    ]
                );
            }
        }

        if (!empty($data['seo'])) {
            $page->seo
                ? $page->seo()->update($data['seo'])
                : $page->seo()->create($data['seo']);
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'About page updated',
            'data'    => $page->load(['sections.details.language', 'seo'])
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

    // ─── DELETE ───────────────────────────────────────────────────

    public function destroy()
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $page = AboutPage::with(['sections.details', 'seo'])->findOrFail(1);

        foreach ($page->sections as $section) {
            $this->deleteImage($section->image);
            foreach ($section->details as $detail) {
                if ($detail->type === 'image') {
                    $this->deleteImage($detail->value);
                }
            }
        }

        $this->deleteImage($page->seo?->seo_image);
        $page->seo?->delete();
        $page->delete();

        return response()->json(['success' => true, 'message' => 'About page deleted']);
    }
    // ─── DELETE SECTION ───────────────────────────────────────────

    public function destroySection($sectionId)
    {
        if ($error = $this->authorizeAdmin()) return $error;

        $section = AboutSection::with('details')->findOrFail($sectionId);

        // Delete section image
        $this->deleteImage($section->image);

        // Delete all image type details
        foreach ($section->details as $detail) {
            if ($detail->type === 'image') {
                $this->deleteImage($detail->value);
            }
        }

        // details deleted automatically via cascadeOnDelete
        $section->delete();

        return response()->json([
            'success' => true,
            'message' => 'Section deleted'
        ]);
    }
}
