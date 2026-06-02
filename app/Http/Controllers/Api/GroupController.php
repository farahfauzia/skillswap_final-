<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class GroupController extends Controller
{
    /**
     * List groups the authenticated user belongs to.
     */
    public function index()
    {
        $user = Auth::guard('api')->user();
        $groups = $user->groups()->with('users')->get();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $groups,
        ], Response::HTTP_OK);
    }

    /**
     * Create a new group.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:groups,name',
            'description' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $group = Group::create($validator->validated());
        // attach creator as owner
        $user = Auth::guard('api')->user();
        $group->users()->attach($user->id, ['role' => 'owner']);

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_CREATED,
            'message' => 'Group created',
            'data' => $group,
        ], Response::HTTP_CREATED);
    }

    /**
     * Show a group with members.
     */
    public function show($id)
    {
        $group = Group::with('users')->findOrFail($id);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $group,
        ], Response::HTTP_OK);
    }

    /**
     * Update group (owner only).
     */
    public function update(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        $user = Auth::guard('api')->user();
        if (!$group->users()->where('user_id', $user->id)->wherePivot('role', 'owner')->exists()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only group owner can update',
            ], Response::HTTP_FORBIDDEN);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255|unique:groups,name,' . $group->id,
            'description' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $group->update($validator->validated());
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Group updated',
            'data' => $group,
        ], Response::HTTP_OK);
    }

    /**
     * Delete group (owner only).
     */
    public function destroy($id)
    {
        $group = Group::findOrFail($id);
        $user = Auth::guard('api')->user();
        if (!$group->users()->where('user_id', $user->id)->wherePivot('role', 'owner')->exists()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only group owner can delete',
            ], Response::HTTP_FORBIDDEN);
        }
        $group->delete();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Group deleted',
        ], Response::HTTP_OK);
    }

    /**
     * List members of a group.
     */
    public function members($id)
    {
        $group = Group::with('users')->findOrFail($id);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $group->users,
        ], Response::HTTP_OK);
    }

    /**
     * Add a member to a group (owner only).
     */
    public function addMember(Request $request, $groupId)
    {
        $group = Group::findOrFail($groupId);
        $owner = Auth::guard('api')->user();
        if (!$group->users()->where('user_id', $owner->id)->wherePivot('role', 'owner')->exists()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only group owner can add members',
            ], Response::HTTP_FORBIDDEN);
        }
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:owner,member',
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
        // prevent duplicate
        if ($group->users()->where('user_id', $data['user_id'])->exists()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_CONFLICT,
                'message' => 'User already a member',
            ], Response::HTTP_CONFLICT);
        }
        $group->users()->attach($data['user_id'], ['role' => $data['role']]);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_CREATED,
            'message' => 'Member added',
        ], Response::HTTP_CREATED);
    }

    /**
     * Remove a member from a group (owner only).
     */
    public function removeMember($groupId, $userId)
    {
        $group = Group::findOrFail($groupId);
        $owner = Auth::guard('api')->user();
        if (!$group->users()->where('user_id', $owner->id)->wherePivot('role', 'owner')->exists()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only group owner can remove members',
            ], Response::HTTP_FORBIDDEN);
        }
        // cannot remove owner themselves
        $member = $group->users()->where('user_id', $userId)->first();
        if (!$member) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_NOT_FOUND,
                'message' => 'Member not found',
            ], Response::HTTP_NOT_FOUND);
        }
        // prevent removing the last owner
        $pivot = $group->users()->where('user_id', $userId)->first()->pivot;
        if ($pivot->role === 'owner') {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Cannot remove owner',
            ], Response::HTTP_FORBIDDEN);
        }
        $group->users()->detach($userId);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Member removed',
        ], Response::HTTP_OK);
    }
}
?>
