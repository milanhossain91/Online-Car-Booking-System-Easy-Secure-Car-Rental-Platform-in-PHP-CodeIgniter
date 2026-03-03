<?php

namespace App\Http\Controllers;

use App\Models\Host;
use App\Models\User;
use Illuminate\Http\Request;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\DataImport;
use App\Exports\CategoriesExport;
use App\Mail\HostVerifiedMail;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class HostController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $search = $request->input('search', '');

        $query = Host::with('user')->withCount('properties')
            ->orderBy('id', 'desc')
            ->orderByDesc('verify_status');

        if ($search) {
            $query->whereHas('user', function ($userQuery) use ($search) {
                $userQuery->where('first_name', 'LIKE', '%' . $search . '%')
                    ->orWhere('last_name', 'LIKE', '%' . $search . '%')
                    ->orWhere('email', 'LIKE', '%' . $search . '%')
                    ->orWhere('phone', 'LIKE', '%' . $search . '%');
            })->orWhere('company_name', 'LIKE', '%' . $search . '%')
                ->orWhere('city', 'LIKE', '%' . $search . '%')
                ->orWhere('post_code', 'LIKE', '%' . $search . '%')
                ->orWhere('website', 'LIKE', '%' . $search . '%')
                ->orWhere('country', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('paginate', 10);
        $hosts = $query->paginate($perPage);

        return response()->json($hosts);
    }

    public function show($id)
    {
        $host = Host::with('user')->find($id);

        if (!$host) {
            return response()->json(['message' => 'Host not found'], 404);
        }

        return response()->json($host);
    }
    
    
    public function profileGet($id)
	{
		$host = Host::with('user', 'countryData', 'countryData.continent')
					->where('user_id', $id)
					->first();

		if (!$host) {
			return response()->json(['message' => 'Host not found'], 404);
		}

		return response()->json($host);
	}


    public function verified($id, Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 401);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }
         DB::beginTransaction();

        try {
            $host = Host::with('user')->findOrFail($id);


            if (isset($host->verify_status) && $host->verify_status != '0') {
                return response()->json(['status' => 'error', 'message' => 'Host cannot be Verified Because already Action Done']);
            }

            $host->update([
                'verify_status' => 1,
                'verified_at' => now(),
                'verified_by' => auth()->user()->id,
            ]);
            // dd($host);

            Mail::to($host->user->email)->send(new HostVerifiedMail($host));

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Host Verified successfully', 'host' => $host]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    
    public function hostVarified($id, Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 401);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }
         DB::beginTransaction();

        try {
            $host = Host::with('user')->findOrFail($id);


            if (isset($host->verify_status) && $host->verify_status != '0') {
                return response()->json(['status' => 'error', 'message' => 'Host cannot be Verified Because already Action Done']);
            }

            $host->update([
                'verify_status' => 1,
                'verified_at' => now(),
                'verified_by' => auth()->user()->id,
            ]);
            // dd($host);

            Mail::to($host->user->email)->send(new HostVerifiedMail($host));

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Host Verified successfully', 'host' => $host]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
