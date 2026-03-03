<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Branch;

class CheckFrontendOrigin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $origin = $request->headers->get('origin') ?? $request->headers->get('referer');
        $originHost = parse_url($origin, PHP_URL_HOST); // you can use host or full origin



        if (!$user) {
            return response()->json(['status' => "error", 'message' => 'unauthenticated.'], 401);
        }

        if ($user->hasRole('Super Admin')) {
            return $next($request);
        }

        // Match origin with branches.base_url
        $isAllowed = Branch::where('id', $user->branch_id)->where('base_url', 'LIKE', "%$originHost%")->exists();

        if ($isAllowed) {
            return $next($request);
        }

        return response()->json(['status' => "error", 'message' => 'Access denied. Invalid origin.', 'origin' => $originHost], 403);
    }
}
