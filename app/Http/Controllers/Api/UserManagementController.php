<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class UserManagementController extends Controller
{
    /**
     * List all users (admin & superadmin).
     */
    public function index()
    {
        $users = User::all();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data'   => $users,
        ], Response::HTTP_OK);
    }

    /**
     * Show a specific user.
     */
    public function show($id)
    {
        $user = User::findOrFail($id);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data'   => $user,
        ], Response::HTTP_OK);
    }

    /**
     * Create a new user (admin & superadmin).
     */
    public function store(Request $request)
    {
        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'status'   => 'sometimes|in:active,suspended',
        ];

        $authUser = Auth::guard('api')->user();
        if ($authUser && $authUser->role === 'superadmin') {
            $rules['role'] = 'sometimes|in:user,admin';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status'  => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();
        $data['password'] = bcrypt($data['password']);
        $user = User::create($data);

        return response()->json([
            'success' => true,
            'status'  => Response::HTTP_CREATED,
            'message' => 'User created',
            'data'    => $user,
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a user (admin & superadmin).
     */
    public function update(Request $request, $id)
    {
        $rules = [
            'name'   => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $id,
            'status' => 'sometimes|in:active,suspended',
        ];

        $authUser = Auth::guard('api')->user();
        if ($authUser && $authUser->role === 'superadmin') {
            $rules['role'] = 'sometimes|in:user,admin';
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status'  => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $user = User::findOrFail($id);
        $user->update($validator->validated());
        return response()->json([
            'success' => true,
            'status'  => Response::HTTP_OK,
            'message' => 'User updated',
            'data'    => $user,
        ], Response::HTTP_OK);
    }

    /**
     * Delete a user (admin & superadmin).
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json([
            'success' => true,
            'status'  => Response::HTTP_OK,
            'message' => 'User deleted',
        ], Response::HTTP_OK);
    }

    /**
     * Return the count of active users.
     */
    public function activeCount()
    {
        $count = User::where('status', 'active')->count();
        return response()->json([
            'success' => true,
            'status'  => Response::HTTP_OK,
            'data'    => ['active_users' => $count],
        ], Response::HTTP_OK);
    }
}
?>
