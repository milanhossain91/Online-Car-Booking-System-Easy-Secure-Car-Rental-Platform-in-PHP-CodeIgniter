<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Imports\BanksImport;
use App\Exports\BanksExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class BankController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Bank::query();

        if ($request->has('q')) {
            $query->where('name', 'LIKE', '%' . $request->q . '%')
                  ->orWhere('status', 'LIKE', '%' . $request->q . '%');
        }

        if ($request->has('sortBy') && $request->has('orderBy')) {
            $query->orderBy($request->sortBy, $request->orderBy);
        }

        $perPage = $request->get('per_page', 10);
        $banks = $query->paginate($perPage);

        return response()->json([
            'data' => $banks->items(),
            'total' => $banks->total(),
            'current_page' => $banks->currentPage(),
            'per_page' => $banks->perPage()
        ], 200);
    }


    public function store(Request $request)
    {
        $bank = Bank::create($request->all());
        return response()->json($bank, 201);
    }

    public function show($id)
    {
        $bank = Bank::findOrFail($id);
        return response()->json($bank);
    }

    public function update(Request $request, $id)
    {
        $bank = Bank::findOrFail($id);
        $bank->update($request->all());
        return response()->json($bank, 200);
    }

    public function destroy($id)
    {
        Bank::findOrFail($id)->delete();
        return response()->json('Bank deleted successfully', 200);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            Excel::import(new BanksImport, $request->file('file'));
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

        return Excel::download(new BanksExport, 'banks.xlsx');
    }
}
