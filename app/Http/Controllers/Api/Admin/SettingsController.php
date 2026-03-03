<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingsController extends Controller
{

    public function store(Request $request)
    {
        if ($auth = $this->authorizeUser()) {
            return $auth;
        }

        $validated = $request->validate([
            'section' => ['required', 'string', Rule::in(['header','footer','general'])],
            'settings' => ['required', 'array'],
            'settings.*.label' => ['required', 'string', 'max:255'],
            'settings.*.key' => ['required', 'string', 'max:255'],
            'settings.*.type' => ['required', 'string'],
            'settings.*.sort_order' => ['nullable', 'integer'],
            'settings.*.meta' => ['nullable', 'array'],
            'settings.*.value' => ['nullable'],
        ]);

        foreach ($validated['settings'] as $index => $item) {

            $value = $item['value'] ?? null;

            // 🔍 Get existing setting (if any)
            $existing = Setting::where('code', 'header')
                ->where('key', $item['key'])
                ->first();

            // 🖼 Image upload handling
            if (
                $item['type'] === 'image' &&
                $request->hasFile("settings.$index.value")
            ) {
                $file = $request->file("settings.$index.value");

                // 🧹 Delete old image (safe)
                if (
                    $existing &&
                    $existing->value &&
                    str_starts_with($existing->value, '/storage/')
                ) {
                    $oldPath = str_replace('/storage/', '', $existing->value);

                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }

                // 💾 Store new image
                $path = $file->store('uploads/header', 'public');
                $value = '/'.$path;
            }

            Setting::updateOrCreate(
                [
                    'code' => $validated['section'],
                    'key'  => $item['key'],
                ],
                [
                    'label'      => $item['label'],
                    'value'      => $value,
                    'type'       => $item['type'],
                    'sort_order' => $item['sort_order'] ?? 0,
                    'meta'       => $item['meta'] ?? null,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Header settings saved successfully'
        ]);
    }

    public function index(Request $request)
    {
        // if ($auth = $this->authorizeUser()) {
        //     return $auth;
        // }

        $section = $request->query('section', 'header');

        $settings = Setting::where('code', $section)
            ->orderBy('sort_order', 'asc')
            ->get()
            ->map(function ($setting) {
                return [
                    'label' => $setting->label,
                    // 'code' => $setting->code,
                    'key' => $setting->key,
                    'value' => $setting->value_decoded,
                    'sort_order' => $setting->sort_order,
                    'type' => $setting->type,
                    'meta' => $setting->meta,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $settings
        ]);
    }

public function destroy(Request $request,$key)
{

    if ($auth = $this->authorizeUser()) {
        return $auth;
    }

    $validated = $request->validate([
        'section' => ['required', 'string', 'max:255'],
    ]);


    $setting = Setting::where('code', $validated['section'])
        ->where('key', $key)
        ->first();

    if (!$setting) {
        return response()->json([
            'success' => false,
            'message' => 'Setting not found'
        ], 404);
    }

    if ($setting->type === 'image' && !empty($setting->value)) {
        $path = str_replace('/storage/', '', $setting->value);
        Storage::disk('public')->delete($path);
    }

    $setting->delete();

    return response()->json([
        'success' => true,
        'message' => 'Setting deleted successfully'
    ]);
}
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
public function indexPublic(Request $request)
{
    $section = $request->query('section', 'header');

    $settings = Setting::where('code', $section)
        ->orderBy('sort_order', 'asc')
        ->get()
        ->map(function ($setting) {

            $value = $setting->value_decoded;

            // Detect menu setting
             if ( ($setting->type === 'select' || $setting->key === 'menu' || Str::startsWith($setting->key, 'menu_') || Str::endsWith($setting->key, '_menu')) &&
    is_numeric($setting->value)) {
                $menuId = (int) $setting->value;
                // dd($menuId);

                $menu = Menu::where('id', $menuId)
                    ->where('status', 'active')
                    ->first();

                $value = $menu->items;
            }

            return [
                'label' => $setting->label,
                'key'   => $setting->key,
                'value' => $value,
                'meta'  => $setting->meta ? json_decode($setting->meta, true) : null,
            ];
        })
    
->groupBy('label');

    return response()->json([
        'success' => true,
        'data' => $settings
    ]);
}


}
