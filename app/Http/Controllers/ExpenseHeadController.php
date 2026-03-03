<?php

namespace App\Http\Controllers;

use App\Models\ExpenseHead;
use Illuminate\Http\Request;
use App\Imports\ExpenseHeadsImport;
use App\Exports\ExpenseHeadsExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class ExpenseHeadController extends Controller
{

    public function expense_head_all()
    {
        $expenseHead = ExpenseHead::all();
        return response()->json($expenseHead);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = ExpenseHead::query();

        if ($request->has('q')) {
            $query->where('name', 'LIKE', '%' . $request->q . '%')
                ->orWhere('status', 'LIKE', '%' . $request->q . '%');
        }

        if ($request->has('sortBy') && $request->has('orderBy')) {
            $query->orderBy($request->sortBy, $request->orderBy);
        }

        $perPage = $request->get('per_page', 10);
        $expenseHeads = $query->paginate($perPage);

        return response()->json([
            'data' => $expenseHeads->items(),
            'total' => $expenseHeads->total(),
            'current_page' => $expenseHeads->currentPage(),
            'per_page' => $expenseHeads->perPage(),
        ], 200);
    }
    public function store(Request $request)
    {
        $expenseHead = ExpenseHead::create($request->all());
        return response()->json($expenseHead, 201);
    }

    public function show($id)
    {
        $expenseHead = ExpenseHead::findOrFail($id);
        return response()->json($expenseHead);
    }

    public function update(Request $request, $id)
    {
        $expenseHead = ExpenseHead::findOrFail($id);
        $expenseHead->update($request->all());
        return response()->json($expenseHead, 200);
    }

    public function destroy($id)
    {
        ExpenseHead::findOrFail($id)->delete();
        return response()->json('Expense head deleted successfully', 200);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            Excel::import(new ExpenseHeadsImport, $request->file('file'));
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

        return Excel::download(new ExpenseHeadsExport, 'expense_heads.xlsx');
    }
}
