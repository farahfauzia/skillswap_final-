<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Hash;

class AdminManagementController extends Controller
{
    /**
     * List all admin users.
     */
    public function index()
    {
        $admins = User::where('role', 'admin')->get();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $admins,
        ], Response::HTTP_OK);
    }

    /**
     * Store a new admin user.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = $validator->validated();
        $data['password'] = Hash::make($data['password']);
        $data['role'] = 'admin';
        $admin = User::create($data);

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_CREATED,
            'message' => 'Admin created',
            'data' => $admin,
        ], Response::HTTP_CREATED);
    }

    /**
     * Show a specific admin.
     */
    public function show($id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $admin,
        ], Response::HTTP_OK);
    }

    /**
     * Update an admin user.
     */
    public function update(Request $request, $id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $admin->id,
            'password' => 'sometimes|string|min:6',
            'status' => 'sometimes|in:active,suspended',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $data = $validator->validated();
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        $admin->update($data);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Admin updated',
            'data' => $admin,
        ], Response::HTTP_OK);
    }

    /**
     * Delete an admin user.
     */
    public function destroy($id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);
        $admin->delete();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Admin deleted',
        ], Response::HTTP_OK);
    }
}
?>
