<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Host;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Mail;
use App\Mail\HostVerifiedMail;

class HostController extends Controller
{
public function destroy($id)
{
    $user = Auth::user();
    if(!$user){
        return response()->json([
            'success' => false,
            'message' => 'You are not authenticated!'
        ], 403);
    }

    if ($user->user_type !== 3) {
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized!'
        ], 403);
    }

    try {
        $host = Host::findOrFail($id);
    } catch (ModelNotFoundException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Host not found!'
        ], 404);
    }

    $host->update([
        'deleted_by' => $user->id,
    ]);

    $host->delete();

    return response()->json([
        'success' => true,
        'message' => 'Host deleted successfully!'
    ], 200);
}

public function hostVarified($id)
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

    try {
            $host = Host::with('user')->findOrFail($id);
    } catch (ModelNotFoundException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Host not found!'
        ], 404);
    }

    // Prevent re-verification (optional but recommended)
    if ($host->verify_status === 1) {
        return response()->json([
            'success' => false,
            'message' => 'Host is already verified!'
        ], 409);
    }

    $host->update([
        'verified_by'   => $user->id,
        'verified_at'   => now(),
        'verify_status' => 1,
    ]);
    // \Log::info('Host email:', ['email' => $host->user->email]);

    // dd($host->user->email);
    if ($host->user->email) {
        Mail::to($host->user->email)->send(new HostVerifiedMail($host));
    }

    return response()->json([
        'success' => true,
        'message' => 'Host verified successfully!'
    ], 200);
}




}
