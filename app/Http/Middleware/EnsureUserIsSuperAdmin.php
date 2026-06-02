<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Please login first'
            ], 401);
        }

        if (auth()->user()->role !== 'superadmin') {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are not a superadmin'
            ], 403);
        }

        return $next($request);
    }
}
