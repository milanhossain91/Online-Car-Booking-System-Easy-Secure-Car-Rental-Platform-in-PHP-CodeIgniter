<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\ExpenseCategory;
use Exception;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;


class ExpenseCategoryController extends Controller
{


    public function allExpenseCategory()
    {
        $data['expense_category'] = ExpenseCategory::get();
        return $data;
    }

    public function allExpenseCategoryPaginated(Request $request)
    {
        $search = $request->input('search', '');

        $query = ExpenseCategory::latest();

        if ($search) {
            $query->where('name', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('paginate', 10);
        $categories = $query->paginate($perPage);

        return response()->json($categories);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:191|unique:expense_categories,name',
                'status' => 'required|string|max:191',
            ]);

            $expenseCategory = new ExpenseCategory();
            $expenseCategory->name = $request->name;
            $expenseCategory->status = $request->status;
            $expenseCategory->save();
            return response()->json($expenseCategory, 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json(['error' => 'Failed to create Expense Category', 'message' => $e->getMessage()], 500);
        }
    }
}
