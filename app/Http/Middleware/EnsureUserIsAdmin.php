<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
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

        if (!in_array(auth()->user()->role, ['admin', 'superadmin'])) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are not an admin or superadmin'
            ], 403);
        }

        return $next($request);
    }
}
