<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Generic;
use Illuminate\Validation\ValidationException;
use Exception;
use DB;


class GenericController extends Controller
{



    /**
     * search Generic.
     *
     * @param  int  $id
     * @return AnonymousResourceCollection
     */

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:191|unique:generics,name',
                'status' => 'required|string|max:191',
            ]);

            $generic = new Generic();
            $generic->name = $request->name;
            $generic->category = $request->category ?? null;
            $generic->status = $request->status;
            $generic->created_by = auth()->user()->id;
            $generic->save();
            return response()->json($generic, 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json(['error' => 'Failed to create Generic', 'message' => $e->getMessage()], 500);
        }
    }




    public function search(Request $request)
    {
        $term = $request->term;

        $generics = Generic::where('name', 'LIKE',  $term . '%')
            // ->orWhere('category', 'LIKE', '%' . $term . '%')
            ->take(10)
            ->get();

        return $generics;
    }

    public function allGenericPaginated(Request $request)
    {
        $search = $request->input('search', '');

        $query = Generic::orderBy('name', 'asc');

        if ($search) {
            $query->where('name', 'LIKE', '%' . $search . '%')
                ->orWhere('category', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('per_page', 10);
        $categories = $query->paginate($perPage);

        return response()->json($categories);
    }
}
