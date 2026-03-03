<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;

use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class CurrencyController extends Controller
{
    public function __construct()
    {
        // Optional: Require authentication for all routes
        $this->middleware('auth:sanctum');
    }

    // List all currencies, including soft-deleted
    
    public function index()
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $currencies = Currency::get();
        return response()->json($currencies);
    }

    // Show a single currency
    public function show($id)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $currency = Currency::findOrFail($id);
        return response()->json($currency);
    }

    // Create a new currency (admin only)
    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name'       => 'required|string|max:255',
            'short_name' => 'required|string|max:10|unique:currencies,short_name',
            'status'     => ['required', Rule::in([1,0])],
            'rate'       => 'required|numeric|min:0',
        ]);

        $currency = Currency::create([
            'name'       => $request->name,
            'short_name' => $request->short_name,
            'status'     => $request->status,
            'rate'       => $request->rate,
            'created_by' => $user->id,
        ]);

        return response()->json($currency, 201);
    }

    // Update an existing currency (admin only)
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $currency = Currency::findOrFail($id);

        $request->validate([
            'name'       => 'sometimes|required|string|max:255',
            'short_name' => ['sometimes', 'required', 'string', 'max:10', Rule::unique('currencies')->ignore($currency->id)],
            'status'     => ['sometimes', 'required', Rule::in([1,0])],
            'rate'       => 'sometimes|required|numeric|min:0',
        ]);

        $currency->update(array_merge(
            $request->only(['name', 'short_name', 'status', 'rate']),
            ['updated_by' => $user->id]
        ));

        return response()->json($currency);
    }

    // Soft delete a currency (admin only)
    public function destroy($id)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $currency = Currency::findOrFail($id);
        $currency->deleted_by = $user->id;
        $currency->save();
        $currency->delete();

        return response()->json(['message' => 'Currency deleted successfully']);
    }

    // Restore a soft-deleted currency (admin only)
    public function restore($id)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $currency = Currency::findOrFail($id);
        $currency->restore();
        $currency->deleted_by = null;
        $currency->save();

        return response()->json(['message' => 'Currency restored successfully']);
    }
}
