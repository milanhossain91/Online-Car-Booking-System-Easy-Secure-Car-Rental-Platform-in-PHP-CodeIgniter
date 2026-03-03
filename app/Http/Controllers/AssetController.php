<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Imports\AssetsImport;
use App\Exports\AssetsExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query();

        if ($request->has('q')) {
            $query->where('name', 'LIKE', '%' . $request->q . '%')
                  ->orWhere('details', 'LIKE', '%' . $request->q . '%')
                  ->orWhere('purchase_date', 'LIKE', '%' . $request->q . '%')
                  ->orWhere('price', 'LIKE', '%' . $request->q . '%');
        }

        if ($request->has('sortBy') && $request->has('orderBy')) {
            $query->orderBy($request->sortBy, $request->orderBy);
        }

        $perPage = $request->get('per_page', 10);
        $assets = $query->paginate($perPage);

        return response()->json([
            'data' => $assets->items(),
            'total' => $assets->total(),
            'current_page' => $assets->currentPage(),
            'per_page' => $assets->perPage(),
        ], 200);
    }

    public function store(Request $request)
    {
        $asset = Asset::create($request->all());
        return response()->json($asset, 201);
    }

    public function show($id)
    {
        $asset = Asset::findOrFail($id);
        return response()->json($asset);
    }

    public function update(Request $request, $id)
    {
        $asset = Asset::findOrFail($id);
        $asset->update($request->all());
        return response()->json($asset, 200);
    }

    public function destroy($id)
    {
        Asset::findOrFail($id)->delete();
        return response()->json('Asset deleted successfully', 200);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            Excel::import(new AssetsImport, $request->file('file'));
            return response()->json(['message' => 'File uploaded successfully'], 200);
        } catch (ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = 'Row '.$failure->row().': '.$failure->errors()[0];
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

        return Excel::download(new AssetsExport, 'assets.xlsx');
    }
    
}
