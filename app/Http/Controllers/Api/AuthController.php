<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'user'
        ]);

        return response()->json([
            'success' => true,
            'status' => 201,
            'message' => 'Registration successful',
            'data' => $user
        ], 201);
    }

    public function loginUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Email and password are required',
                'errors' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = JWTAuth::user();

        if ($user->role !== 'user') {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are not a user, please login via admin page'
            ], 403);
        }

        return $this->respondWithToken($token);
    }

    public function loginAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Email and password are required',
                'errors' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = JWTAuth::user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are not an admin'
            ], 403);
        }

        return $this->respondWithToken($token);
    }

    public function loginSuperadmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Email and password are required',
                'errors' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = JWTAuth::user();

        if ($user->role !== 'superadmin') {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are not a superadmin'
            ], 403);
        }

        return $this->respondWithToken($token);
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Login successful',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => JWTAuth::user()
        ]);
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::parseToken());
        } catch (\Exception $e) {
            // Token is already invalid or not present
        }

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Logout successful'
        ]);
    }

    public function me()
    {
        try {
            return response()->json([
                'success' => true,
                'status' => 200,
                'data' => JWTAuth::user()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status' => 401,
                'message' => 'Invalid or expired token'
            ], 401);
        }
    }
}
