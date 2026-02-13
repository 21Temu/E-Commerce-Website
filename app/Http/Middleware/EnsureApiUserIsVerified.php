<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class EnsureApiUserIsVerified
{
    /**
     * Handle an incoming API request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return response()->json([
                'message' => 'Unauthenticated',
                'status' => 'error'
            ], 401);
        }

        $user = Auth::user();
        
        // Check if user is verified as vendor (using your custom verification system)
        // This checks the 'is_verified' field that admin sets to true when approving
        if (!$user->is_verified) {
            return response()->json([
                'message' => 'Vendor account not verified. Please complete verification first.',
                'status' => 'unverified',
                'redirect' => route('verification.request')
            ], 403);
        }

        return $next($request);
    }
}