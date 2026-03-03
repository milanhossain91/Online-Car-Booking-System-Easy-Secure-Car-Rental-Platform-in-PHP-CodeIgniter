<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\DataImport;
use App\Exports\CategoriesExport;
use Exception;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class CityController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $search = $request->input('search', '');

        $query = City::with('country')->orderBy('id', 'desc');

        if ($search) {
            $query->where('name', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('paginate', 10);
        $cities = $query->paginate($perPage);

        return response()->json($cities);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
       

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('countries', 'name')->whereNull('deleted_at'),
            ],
            'status' => 'required|boolean',
            'country_id' => 'required|exists:countries,id',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()], 422);
        }
        DB::beginTransaction();
        try {

            $exists=City::where('name',$request->name)->where('country_id',$request->country_id)->exists();
            if(!$exists){
                    $imagePath = null;
                    if ($request->hasFile('image_path')) {
                        $imagePath = $request->file('image_path')->store('cities', 'public');
                    }

                    $city = City::create([
                        'name' => $request->name,
                        'status' => $request->status,
                        'created_by' => auth()->user()->id,
                        'image_path' => $imagePath,
                        'country_id' => $request->country_id,
                        'meta_title' => $request->meta_title,
                        'meta_description' => $request->meta_description,

                    ]);
            }
            else{

                    return response()->json([
                        'status' => 'error',
                        'message' => 'City Already exists',
                    ], 422);
            }
          

            

            DB::commit(); // Commit transaction

            return response()->json(['status' => 'success', 'message' => 'Successfully city stored', 'city' => $city], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $city = City::whereNull('deleted_at')->find($id);

        if (!$city) {
            return response()->json(['status' => 'error', 'message' => 'City not found'], 404);
        }

        return response()->json(['status' => 'success', 'city' => $city]);
    }

    public function update(Request $request, $id)
    {
        $city = City::whereNull('deleted_at')->find($id);

        if (!$city) {
            return response()->json(['status' => 'error', 'message' => 'City not found'], 404);
        }
        // Validate input data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'status' => 'required|boolean',
            'country_id' => 'required|exists:countries,id',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $imagePath = $city->image_path;
            if ($request->hasFile('image_path')) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('image_path')->store('cities', 'public');
            }

            $city->update([
                'name' => $request->name,
                'status' => $request->status,
                'country_id' => $request->country_id,
                'image_path' => $imagePath,
                'updated_by' => auth()->user()->id,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Successfully city updated',
                'city' => $city
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }



    public function destroy($id)
    {
        $city = City::whereNull('deleted_at')->find($id);

        if (!$city) {
            return response()->json(['status' => 'error', 'message' => 'City not found'], 404);
        }

        DB::beginTransaction();
        try {
            $city->deleted_by = auth()->user()->id;
            $city->save();
            $city->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Successfully city deleted'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function search(Request $request)
    {
        $term = $request->term;

        $cities = City::where('name', 'LIKE',  $term . '%')
            ->take(10)
            ->get();

        return $cities;
    }
}
