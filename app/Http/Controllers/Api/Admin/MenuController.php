<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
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

    /**
     * STORE MENU
     */
    public function store(Request $request)
    {
        if ($auth = $this->authorizeUser()) {
            return $auth;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255',Rule::unique('menus', 'name')],
            'status' => ['required', Rule::in(['active','inactive'])],
            'location' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*' => ['array'],
        ]);

        $menu = Menu::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Menu created successfully',
            'data' => $menu
        ], 201);
    }

    /**
     * UPDATE MENU
     */
public function update(Request $request, $id)
{
    if ($auth = $this->authorizeUser()) {
        return $auth;
    }

    $menu = Menu::find($id);

    if (!$menu) {
        return response()->json([
            'success' => false,
            'message' => 'Menu not found'
        ], 404);
    }

    $validated = $request->validate([
        'name' => [
            'sometimes',
            'string',
            'max:255',
            Rule::unique('menus', 'name')->ignore($menu->id),
        ],
        'status' => ['sometimes', Rule::in(['active','inactive'])],
        'location' => ['sometimes', 'string'],
        'items' => ['sometimes', 'array'],
        'items.*' => ['array'],
    ]);

    $menu->update($validated);

    return response()->json([
        'success' => true,
        'message' => 'Menu updated successfully',
        'data' => $menu
    ]);
}


    /**
     * INDEX
     */
    public function index()
    {
        if ($auth = $this->authorizeUser()) {
            return $auth;
        }

        return response()->json([
            'success' => true,
            'data' => Menu::latest()->get()
        ]);
    }

    /**
     * SHOW
     */
    public function show($id)
    {
        if ($auth = $this->authorizeUser()) {
            return $auth;
        }

        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $menu
        ]);
    }

    /**
     * DELETE
     */
    public function destroy($id)
    {
        if ($auth = $this->authorizeUser()) {
            return $auth;
        }

        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu not found'
            ], 404);
        }

        $menu->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu deleted successfully'
        ]);
    }
}
