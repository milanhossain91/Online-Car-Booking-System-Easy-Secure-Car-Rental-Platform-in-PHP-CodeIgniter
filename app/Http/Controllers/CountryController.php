<?php

namespace App\Http\Controllers;

use App\Models\Country;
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

class CountryController extends Controller
{
    /**
     * Display a listing of the resource.
     */

        public function all(Request $request)
    {
        $search = $request->input('search', '');

        $query = Country::select('id','name','full_name')->orderBy('id', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%");
            });
        }

        // $perPage = $request->input('paginate', 10);
        $countries = $query->get();

        return response()->json($countries);
    }

    public function index(Request $request)
    {
        $search = $request->input('search', '');
    
        $query = Country::orderBy('id', 'desc');
    
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%");
            });
        }
    
        $perPage = $request->input('paginate', 10);
        $countries = $query->paginate($perPage);
    
        return response()->json($countries);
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
            'full_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('countries', 'full_name')->whereNull('deleted_at'),
            ],
            'status' => 'required|boolean',
            'flag' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg',
             'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()], 422);
        }
        DB::beginTransaction();
        try {

            // Handle flag file upload
            $flagPath = null;
            if ($request->hasFile('flag')) {
                $flagPath = $request->file('flag')->store('flags', 'public'); // Store in 'public/flags'
            }

            // Create the country record
            $country = Country::create([
                'name' => $request->name,
                'continent_id' => $request->continent_id,
                'full_name' => $request->full_name,
                'status' => $request->status,
                'created_by' => auth()->user()->id,
                'flag_path' => $flagPath,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
            ]);

            DB::commit(); // Commit transaction

            return response()->json(['status' => 'success', 'message' => 'Successfully country stored', 'country' => $country], 201);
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
        $country = Country::whereNull('deleted_at')->find($id);

        if (!$country) {
            return response()->json(['status' => 'error', 'message' => 'Country not found'], 404);
        }

        return response()->json(['status' => 'success', 'country' => $country]);
    }

    public function update(Request $request, $id)
    {
        $country = Country::whereNull('deleted_at')->find($id);

        if (!$country) {
            return response()->json(['status' => 'error', 'message' => 'Country not found'], 404);
        }
        // Validate input data
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', Rule::unique('countries', 'name')->whereNull('deleted_at')->ignore($country->id)],
            'status' => 'required|boolean',
            'flag' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
             'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $flagPath = $country->flag_path;
            if ($request->hasFile('flag')) {
                if ($flagPath) {
                    Storage::disk('public')->delete($flagPath);
                }
                $flagPath = $request->file('flag')->store('flags', 'public');
            }

            $country->update([
                'name' => $request->name,
                'continent_id' => $request->continent_id,
                'full_name' => $request->full_name,
                'status' => $request->status,
                'flag_path' => $flagPath,
                'updated_by' => auth()->user()->id,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Successfully country updated',
                'country' => $country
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
        $country = Country::whereNull('deleted_at')->find($id);

        if (!$country) {
            return response()->json(['status' => 'error', 'message' => 'Country not found'], 404);
        }

        DB::beginTransaction();
        try {
            $country->deleted_by = auth()->user()->id;
            $country->save();
            $country->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Successfully country deleted'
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

        $countries = Country::where('name', 'LIKE',  $term . '%')
            ->take(10)
            ->get();

        return $countries;
    }
    
    public function continents()
    {
        $continents = DB::table('continents')->get();
    
        return response()->json([
            'status'     => 'success',
            'message'    => 'Continents fetched successfully',
            'continents' => $continents,
        ]);
    }
    
    public function continentsWiseCountry(Request $request)
    {
        $request->validate([
            'continent_id' => 'required|exists:continents,id',
            'search'       => 'nullable|string',
        ]);
    
        $countries = Country::where('continent_id', $request->continent_id)
            ->when($request->search, function ($query) use ($request) {
                $query->where('full_name', 'LIKE', '%' . $request->search . '%');
            })
            ->get();
    
        return response()->json([
            'status'    => 'success',
            'message'   => 'Country fetched successfully',
            'countries' => $countries,
        ]);
    }


}
