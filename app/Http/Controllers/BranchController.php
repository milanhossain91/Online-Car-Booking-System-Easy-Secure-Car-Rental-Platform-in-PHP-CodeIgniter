<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Branch;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{

    public function allBranchPaginated(Request $request)
    {

        $search = $request->input('search', '');
        $perPage = $request->input('paginate', 10);

        $query = Branch::latest('id');

        if ($search) {
            $query->where('organization_name', 'LIKE', '%' . $search . '%')
                ->orWhere('branch', 'LIKE', '%' . $search . '%')
                ->orWhere('address', 'LIKE', '%' . $search . '%');
        }

        $branchs = $query->paginate($perPage);

        return $branchs;
    }
    public function index()
    {
        try {
            $branches = Branch::all();
            return response()->json($branches);
        } catch (Exception $e) {
            return response()->json(['error' => 'Failed to retrieve branches', 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'organization_name' => 'required|string|max:191',
                'branch' => [
                    'required',
                    'string',
                    'max:191',
                    Rule::unique('branch')->where(function ($query) use ($request) {
                        return $query->where('organization_name', $request->input('organization_name'));
                    }),
                ],
            ]);

            $branch = Branch::create($request->all());
            return response()->json(['status' => 'success', 'branch' => $branch, 'message' => 'Successfully Branch created!'], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'error' => 'Failed to create branch', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $branch = Branch::findOrFail($id);
            return response()->json($branch);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => 'error', 'error' => 'Branch not found', 'message' => $e->getMessage()], 404);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'error' => 'Failed to retrieve branch', 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {


        try {

            $branch = Branch::findOrFail($id);
            $request->validate([
                'organization_name' => 'required|string|max:191',
                'branch' => [
                    'required',
                    'string',
                    'max:191',
                    Rule::unique('branch')->where(function ($query) use ($request) {
                        return $query->where('organization_name', $request->input('organization_name'));
                    })->ignore($branch->id),
                ],

            ]);

            $branch->update($request->all());
            return response()->json(['status' => 'success', 'branch' => $branch, 'message' => 'Successfully Branch updated!'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => 'error', 'error' => 'Branch not found', 'message' => $e->getMessage()], 404);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'error' => 'Failed to update branch', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $branch = Branch::findOrFail($id);
            $branch->delete();
            return response()->json(['status' => 'success', 'message' => 'Successfully Branch deleted!'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['status' => 'error', 'error' => 'Branch not found', 'message' => $e->getMessage()], 404);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'error' => 'Failed to delete branch', 'message' => $e->getMessage()], 500);
        }
    }
    public function allBranch()
    {
        try {
            $branch = Branch::all();
            return $branch;
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Branch not found', 'message' => $e->getMessage()], 404);
        } catch (Exception $e) {
            return response()->json(['error' => 'Failed to delete branch', 'message' => $e->getMessage()], 500);
        }
    }
}
