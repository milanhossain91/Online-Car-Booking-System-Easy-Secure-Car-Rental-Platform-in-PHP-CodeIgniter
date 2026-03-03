<?php

namespace App\Http\Controllers;

use App\Models\AdditionalCash;
use Illuminate\Http\Request;
use Exception;
use App\Imports\ExpensesImport;
use App\Exports\ExpensesExport;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;
use App\Models\CashBalance;

class AdditionalCashesController extends Controller
{
    // public function upload(Request $request)
    // {
    //     $request->validate([
    //         'file' => 'required|mimes:xlsx,xls',
    //     ]);

    //     try {
    //         Excel::import(new ExpensesImport, $request->file('file'));
    //         return response()->json(['message' => 'File uploaded successfully'], 200);
    //     } catch (ValidationException $e) {
    //         $failures = $e->failures();
    //         $errors = [];
    //         foreach ($failures as $failure) {
    //             $errors[] = 'Row ' . $failure->row() . ': ' . $failure->errors()[0];
    //         }
    //         return response()->json(['errors' => $errors], 422);
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }

    // public function export()
    // {
    //     ob_end_clean(); // End any previous output buffering
    //     ob_start();     // Start a new output buffer

    //     return Excel::download(new ExpensesExport, 'expenses.xlsx');
    // }

    // public function expense_all()
    // {
    //     $expenses = Expense::with('expenseHead')->get();
    //     return response()->json($expenses);
    // }

    // public function index(Request $request)
    // {
    //     $query = Expense::with('expenseHead');

    //     if ($request->has('q')) {
    //         $query->where(function ($query) use ($request) {
    //             $query->where('amount', 'LIKE', '%' . $request->q . '%')
    //                 ->orWhereHas('expenseHead', function ($q) use ($request) {
    //                     $q->where('name', 'LIKE', '%' . $request->q . '%');
    //                 });
    //         });
    //     }

    //     if ($request->has('sortBy') && $request->has('orderBy')) {
    //         $query->orderBy($request->sortBy, $request->orderBy);
    //     }

    //     $perPage = $request->get('per_page', 10);
    //     $expenses = $query->paginate($perPage);

    //     return response()->json([
    //         'data' => $expenses->items(),
    //         'total' => $expenses->total(),
    //         'current_page' => $expenses->currentPage(),
    //         'per_page' => $expenses->perPage(),
    //     ], 200);
    // }

    public function store(Request $request)
    {

        try {
            // $request->validate([
            //     'file' => 'nullable|mimes:jpeg,png,jpg,gif,pdf',
            // ], [
            //     'file.mimes' => 'The file must be an image (jpeg, png, jpg, gif) or a PDF.',
            // ]);
            $additional_cash_data = $request->only([
                "amount",
                "comment",
                "type",
            ]);

            $additional_cash_data['branch_id'] = auth()->user()->branch_id;
            $additional_cash_data['created_by'] = auth()->user()->id;



            $additional_cash = AdditionalCash::create($additional_cash_data);

            return response()->json([
                'success' => true,
                'message' => 'Additional Cash created successfully.',
                'data' => $additional_cash
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $additional_cash = AdditionalCash::findOrFail($id);
        return response()->json($additional_cash);
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {

            $additional_cash = AdditionalCash::findOrFail($id);


            $lastBalance = CashBalance::where('branch_id', auth()->user()->branch_id)->latest('id')->first();

            $fromDate = $lastBalance ? Carbon::parse($lastBalance->created_at) : Carbon::now();


            if (isset($additional_cash->created_at) && $additional_cash->created_at < $fromDate) {
                return response()->json(['status' => 'error',  'message' => 'Already cash effect in previous close out. You cannot update this Additional Cash.']);
            }

            $additional_cash_data = $request->only([
                "amount",
                "comment",
                "type",
            ]);

            $additional_cash_data = array_merge($additional_cash_data, ['branch_id' => auth()->user()->branch_id, 'updated_by' => auth()->user()->id]);


            $additional_cash->update($additional_cash_data);


            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Additional Cash Update successfully', 'additional_cash' => $additional_cash], 201);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['status' => 'error',  'message' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        AdditionalCash::findOrFail($id)->delete();
        return response()->json('Expense deleted successfully', 200);
    }

    public function allAdditionalCashPaginated(Request $request)
    {

        $search = $request->input('search', '');
        $perPage = $request->input('paginate', 10);

        $query = AdditionalCash::where('branch_id', auth()->user()->branch_id)
            ->latest('created_at');

        if ($search) {
            $query->where('amount', 'LIKE', '%' . $search . '%')
                ->orWhere('comment', 'LIKE', '%' . $search . '%');
        }

        $additional_cashes = $query->paginate($perPage);


        $lastBalance = CashBalance::where('branch_id', auth()->user()->branch_id)->latest('id')->first();

        $fromDate = $lastBalance ? Carbon::parse($lastBalance->created_at) : Carbon::now();

        $response = $additional_cashes->toArray();
        $response['opening_cash_created_at'] = $fromDate;

        return response()->json($response);
    }
}
