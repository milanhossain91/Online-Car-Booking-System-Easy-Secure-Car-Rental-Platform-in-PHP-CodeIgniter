<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    // protected function redirectTo(Request $request): ?string
    // {
    //     return $request->expectsJson() ? null : route('login');
    // }

    /**
     * Redirects if unauthenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Web routes: redirect to login
        if (!$request->expectsJson() && $request->is('web/*')) {
            return route('login');
        }

        // API routes: return null to avoid redirect
        return null;
    }

    /**
     * Custom unauthenticated response for API
     */
    protected function unauthenticated($request, array $guards)
    {
        if ($request->is('api/*')) {
            // Return custom JSON for API routes
            abort(response()->json([
                'status' => 'error',
                'message' => 'unauthenticated.',
            ], 401));
        }

        // Fallback to default behavior (web)
        parent::unauthenticated($request, $guards);
    }
}
