<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\TokenBlacklistedException;

class HandleApiExceptions
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (AuthenticationException $e) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Please login first'
            ], 401);
        } catch (AccessDeniedHttpException $e) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You do not have access to this page'
            ], 403);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => 'Data not found'
            ], 404);
        } catch (NotFoundHttpException $e) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => 'Endpoint not found'
            ], 404);
        } catch (TokenExpiredException $e) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Token has expired, please login again'
            ], 401);
        } catch (TokenInvalidException $e) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Invalid token, please login again'
            ], 401);
        } catch (TokenBlacklistedException $e) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Token is no longer usable, please login again'
            ], 401);
        } catch (\Throwable $e) {
            $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;

            return response()->json([
                'success' => false,
                'status' => $status,
                'message' => config('app.debug') ? $e->getMessage() : 'An error occurred on the server, please try again later'
            ], $status);
        }
    }
}
