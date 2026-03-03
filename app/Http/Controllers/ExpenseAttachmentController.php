<?php

namespace App\Http\Controllers;

use App\Models\ExpenseAttachment;
use Illuminate\Http\Request;
use DB;
use App\Imports\ExpenseAttachmentsImport;
use App\Exports\ExpenseAttachmentsExport;

use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class ExpenseAttachmentController extends Controller
{
    public function index()
{
    try {
        $perPage = 10; // Number of items per page, you can adjust as needed
        $expenseAttachments = DB::table('expense_attachments')
                                ->join('expenses', 'expenses.id', '=', 'expense_attachments.expense_id')
                                ->join('expense_heads', 'expense_heads.id', '=', 'expenses.expense_head_id')
                                ->select('expense_attachments.*', 'expense_heads.name as expense_head_name')
                                ->paginate($perPage);

        return response()->json($expenseAttachments, 200);
    } catch (\Exception $e) {
        $data = [
            'status' => 'error',
            'message' => "Failed to fetch expense attachments and error is: " . $e->getMessage()
        ];
        return response()->json($data, 400);
    }
}

    public function store(Request $request)
    {
        $attachment = ExpenseAttachment::create($request->all());
        return response()->json($attachment, 201);
    }

    public function show($id)
    {
        $attachment = ExpenseAttachment::findOrFail($id);
        return response()->json($attachment);
    }

    public function update(Request $request, $id)
    {
        $attachment = ExpenseAttachment::findOrFail($id);
        $attachment->update($request->all());
        return response()->json($attachment, 200);
    }

    public function destroy($id)
    {
        ExpenseAttachment::findOrFail($id)->delete();
        return response()->json('Expense attachment deleted successfully', 200);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            Excel::import(new ExpenseAttachmentsImport, $request->file('file'));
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

        return Excel::download(new ExpenseAttachmentsExport, 'expense_attachments.xlsx');
    }
}
