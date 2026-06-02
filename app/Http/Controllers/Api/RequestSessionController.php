<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RequestSession;
use App\Models\StatusRequest;
use App\Models\User;
use App\Notifications\SessionRequestNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RequestSessionController extends Controller
{
    /**
     * Send a collaboration request to a partner.
     */
    public function sendRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_penerima' => 'required|integer|exists:users,id',
            'id_skill' => 'required|integer|exists:skills,id',
            'pesan_tambahan' => 'nullable|string',
            'waktu_pertemuan' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Prevent user from sending request to themselves
        if ($request->id_penerima == $request->user()->id) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => [
                    'id_penerima' => ['Anda tidak dapat mengirimkan request session ke diri Anda sendiri.']
                ]
            ], 422);
        }

        // Get default 'pending' status
        $pendingStatus = StatusRequest::where('nama_status', 'pending')->first();
        if (!$pendingStatus) {
            return response()->json([
                'success' => false,
                'status' => 500,
                'message' => 'Status pending tidak ditemukan di sistem.'
            ], 500);
        }

        $requestSession = RequestSession::create([
            'id_pengirim' => $request->user()->id,
            'id_penerima' => $request->id_penerima,
            'id_skill' => $request->id_skill,
            'id_status' => $pendingStatus->id,
            'pesan_tambahan' => $request->pesan_tambahan,
            'waktu_pertemuan' => $request->waktu_pertemuan,
        ]);

        // Send notification to the receiver
        $penerima = User::find($request->id_penerima);
        $penerima->notify(new SessionRequestNotification($requestSession, 'new_request'));

        $data = $requestSession->load(['pengirim', 'penerima', 'skill', 'status']);

        return response()->json([
            'success' => true,
            'status' => 201,
            'message' => 'Request session sent successfully',
            'data' => $data
        ], 201);
    }

    /**
     * Get list of incoming requests.
     */
    public function incomingRequests(Request $request)
    {
        $incoming = RequestSession::where('id_penerima', $request->user()->id)
            ->with(['pengirim', 'skill', 'status'])
            ->get();

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Incoming requests retrieved successfully',
            'data' => $incoming
        ], 200);
    }

    /**
     * Get list of outgoing requests.
     */
    public function outgoingRequests(Request $request)
    {
        $outgoing = RequestSession::where('id_pengirim', $request->user()->id)
            ->with(['penerima', 'skill', 'status'])
            ->get();

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Outgoing requests retrieved successfully',
            'data' => $outgoing
        ], 200);
    }

    /**
     * Respond to an incoming request (Accept/Reject).
     */
    public function respondRequest(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:accepted,rejected',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $requestSession = RequestSession::find($id);

        if (!$requestSession) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => 'Request session tidak ditemukan.'
            ], 404);
        }

        // Check authorization: only the receiver can respond
        if ($requestSession->id_penerima !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'Anda tidak memiliki otorisasi untuk menanggapi request ini.'
            ], 403);
        }

        // Find corresponding status request record
        $statusName = $request->status; // accepted or rejected
        $status = StatusRequest::where('nama_status', $statusName)->first();

        if (!$status) {
            return response()->json([
                'success' => false,
                'status' => 500,
                'message' => 'Status request tidak valid di sistem.'
            ], 500);
        }

        $requestSession->update([
            'id_status' => $status->id
        ]);

        // Send status update notification back to the sender
        $pengirim = User::find($requestSession->id_pengirim);
        $pengirim->notify(new SessionRequestNotification($requestSession, 'status_updated'));

        $data = $requestSession->load(['pengirim', 'penerima', 'skill', 'status']);

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => "Request session {$statusName} successfully",
            'data' => $data
        ], 200);
    }
}
