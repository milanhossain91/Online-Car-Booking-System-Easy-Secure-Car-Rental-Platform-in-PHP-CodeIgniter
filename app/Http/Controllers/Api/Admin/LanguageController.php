<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class LanguageController extends Controller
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

    public function index(Request $request)
    {
        $this->authorizeAdmin();

        try {
            $request->validate([
                'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
                'search'   => ['sometimes', 'nullable', 'string', 'max:255'],
                'is_active'=> ['sometimes', 'nullable', 'boolean'],
                'sort_by'  => ['sometimes', 'nullable', 'string', 'in:id,code,name,native_name,is_rtl,is_active,created_at,updated_at'],
                'sort_dir' => ['sometimes', 'nullable', 'string', 'in:asc,desc'],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid query parameters.',
                'errors'  => $e->errors(),
            ], 422);
        }

        $perPage  = max(1, min((int) $request->query('per_page', 10), 100));
        $search   = $request->query('search');
        $isActive = $request->query('is_active');
        $sortBy   = $request->query('sort_by', 'id');
        $sortDir  = strtolower($request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $query = Language::query();

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('native_name', 'like', "%{$search}%");
            });
        }

        if ($isActive !== null && $isActive !== '') {
            $query->where('is_active', (int) $isActive);
        }

        $languages = $query->orderBy($sortBy, $sortDir)
                           ->paginate($perPage)
                           ->appends($request->query());

        return response()->json($languages);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        try {
            $data = $request->validate([
                'code'        => ['required', 'string', 'max:10', 'alpha_dash', 'unique:languages,code'],
                'name'        => ['required', 'string', 'max:255'],
                'native_name' => ['nullable', 'string', 'max:255'],
                'is_rtl'      => ['sometimes', 'boolean'],
                'is_active'   => ['sometimes', 'boolean'],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
        }

        $data['is_rtl']     = $data['is_rtl'] ?? false;
        $data['is_active']  = $data['is_active'] ?? true;

        DB::beginTransaction();
        try {
            $language = Language::create($data);
            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Language created successfully.',
                'data'    => $language,
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to create language.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Language $language)
    {
        $this->authorizeAdmin();
        return response()->json($language);
    }

    public function update(Request $request, Language $language)
    {
        $this->authorizeAdmin();

        try {
            $data = $request->validate([
                'code' => [
                    'sometimes', 'string', 'max:10', 'alpha_dash',
                    Rule::unique('languages', 'code')->ignore($language->id),
                ],
                'name'        => ['sometimes', 'string', 'max:255'],
                'native_name' => ['nullable', 'string', 'max:255'],
                'is_rtl'      => ['sometimes', 'boolean'],
                'is_active'   => ['sometimes', 'boolean'],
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
            $language->update($data);
            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Language updated successfully.',
                'data'    => $language,
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update language.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Language $language)
    {
        $this->authorizeAdmin();

        DB::beginTransaction();
        try {
            $language->delete();
            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => 'Deleted successfully.',
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete language.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function all()
    {
        $languages = Language::getActiveLanguages();
        return response()->json(['data' => $languages]);
    }
}