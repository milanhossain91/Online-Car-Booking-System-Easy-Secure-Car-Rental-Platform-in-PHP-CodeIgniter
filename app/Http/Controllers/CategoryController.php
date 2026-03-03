<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\DataImport;
use App\Exports\CategoriesExport;
use Exception;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Category::query();

        if ($request->has('q')) {
            $query->where('name', 'LIKE', '%' . $request->q . '%')
                ->orWhere('status', 'LIKE', '%' . $request->q . '%');
        }

        if ($request->has('sortBy') && $request->has('orderBy')) {
            $query->orderBy($request->sortBy, $request->orderBy);
        }

        $categories = $query->paginate($request->get('per_page', 10));

        return response()->json([
            'data' => $categories->items(),
            'total' => $categories->total(),
            'current_page' => $categories->currentPage(),
            'per_page' => $categories->perPage()
        ]);
    }

    public function category_all()
    {
        $category = Category::all();
        return response()->json($category);
    }



    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:191|unique:categories,name',
                'status' => 'required|string|max:191',
            ]);

            $category = new Category();
            $category->name = $request->name;
            $category->status = $request->status;
            $category->save();
            return response()->json($category, 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json(['error' => 'Failed to create Category', 'message' => $e->getMessage()], 500);
        }
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            Excel::import(new DataImport, $request->file('file'));
            return response()->json(['message' => 'File uploaded successfully'], 200);
        } catch (ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = 'Row ' . $failure->row() . ': ' . $failure->errors()[0];
            }
            return response()->json(['errors' => $errors], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function export()
    {
        ob_end_clean(); // End any previous output buffering
        ob_start();     // Start a new output buffer

        // Proceed to download the Excel file
        return Excel::download(new CategoriesExport, 'categories.xlsx');
    }

    public function show($id)
    {
        $category = Category::findOrFail($id);
        return response()->json($category);
    }

    public function update(Request $request, $id)
    {

        $category = Category::findOrFail($id);
        $category->update($request->all());
        return response()->json($category, 200);
    }

    public function destroy($id)
    {
        Category::findOrFail($id)->delete();
        return response()->json('Category deleted successfully', 200);
    }

    public function search(Request $request)
    {
        $term = $request->term;

        $categories = Category::where('name', 'LIKE', '%' . $term . '%')
            ->take(50)
            ->get();

        return $categories;
    }

    public function allCategoryPaginated(Request $request)
    {
        $search = $request->input('search', '');

        $query = Category::orderBy('name', 'asc');

        if ($search) {
            $query->where('name', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('paginate', 10);
        $categories = $query->paginate($perPage);

        return response()->json($categories);
    }
}
