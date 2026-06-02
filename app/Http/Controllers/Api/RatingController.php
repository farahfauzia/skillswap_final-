<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Database\Eloquent\Builder;

class RatingController extends Controller
{
    /**
     * List ratings given by the authenticated user.
     */
    public function index()
    {
        $user = Auth::guard('api')->user();
        $ratings = $user->ratingsGiven()->with('ratee')->get();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $ratings,
        ], Response::HTTP_OK);
    }

    /**
     * Store a new rating.
     */
    public function store(Request $request)
    {
        $user = Auth::guard('api')->user();
        $validator = Validator::make($request->all(), [
            'ratee_id' => 'required|exists:users,id|not_in:' . $user->id,
            'score' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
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
        $data['rater_id'] = $user->id;
        // enforce one rating per pair (unique constraint already in migration)
        $rating = Rating::create($data);
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_CREATED,
            'message' => 'Rating created',
            'data' => $rating,
        ], Response::HTTP_CREATED);
    }

    /**
     * Show a specific rating.
     */
    public function show($id)
    {
        $user = Auth::guard('api')->user();
        $rating = Rating::with(['rater', 'ratee'])->findOrFail($id);
        // allow only rater or ratee to view
        if ($rating->rater_id !== $user->id && $rating->ratee_id !== $user->id) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Access denied',
            ], Response::HTTP_FORBIDDEN);
        }
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $rating,
        ], Response::HTTP_OK);
    }

    /**
     * Update a rating (only the rater can update).
     */
    public function update(Request $request, $id)
    {
        $user = Auth::guard('api')->user();
        $rating = Rating::findOrFail($id);
        if ($rating->rater_id !== $user->id) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only the rater can update',
            ], Response::HTTP_FORBIDDEN);
        }
        $validator = Validator::make($request->all(), [
            'score' => 'sometimes|required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $rating->update($validator->validated());
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Rating updated',
            'data' => $rating,
        ], Response::HTTP_OK);
    }

    /**
     * Rating summary for a user (average score + count).
     */
    public function userSummary($userId)
    {
        $user = User::findOrFail($userId);
        $avg = (float) $user->ratingsReceived()->avg('score');
        $count = $user->ratingsReceived()->count();

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => [
                'user_id' => (int) $userId,
                'name' => $user->name,
                'average_score' => round($avg, 2),
                'total_ratings' => $count,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Delete a rating (only the rater can delete).
     */
    public function destroy($id)
    {
        $user = Auth::guard('api')->user();
        $rating = Rating::findOrFail($id);
        if ($rating->rater_id !== $user->id) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only the rater can delete',
            ], Response::HTTP_FORBIDDEN);
        }
        $rating->delete();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Rating deleted',
        ], Response::HTTP_OK);
    }

    /**
     * Get rating summary for a specific user.
     * Returns average score, total count, and optional distribution.
     */
    public function summary($userId)
    {
        $user = User::findOrFail($userId);
        $avg = $user->ratingsReceived()->avg('score');
        $count = $user->ratingsReceived()->count();
        return response()->json([
            'success' => true,
            'status'  => Response::HTTP_OK,
            'data'    => [
                'user_id'      => $user->id,
                'average_score'=> $avg ? round($avg, 2) : null,
                'rating_count' => $count,
            ],
        ], Response::HTTP_OK);
    }
}
?>
