<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    /**
     * Create: Send a new chat message.
     */
    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_penerima' => 'required|integer|exists:users,id',
            'pesan' => 'required|string|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Prevent sending message to oneself
        if ($request->id_penerima == $request->user()->id) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => [
                    'id_penerima' => ['Anda tidak dapat mengirim pesan chat ke diri Anda sendiri.']
                ]
            ], 422);
        }

        $chat = Chat::create([
            'id_pengirim' => $request->user()->id,
            'id_penerima' => $request->id_penerima,
            'pesan' => $request->pesan,
            'status_dibaca' => false
        ]);

        $data = $chat->load(['pengirim', 'penerima']);

        return response()->json([
            'success' => true,
            'status' => 201,
            'message' => 'Message sent successfully',
            'data' => $data
        ], 201);
    }

    /**
     * Read: Get chat history with a specific partner.
     * Also automatically marks incoming unread messages as read.
     */
    public function getChatsWithUser(Request $request, $partnerId)
    {
        $authId = $request->user()->id;

        $partnerExists = User::where('id', $partnerId)->exists();
        if (!$partnerExists) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => 'Partner tidak ditemukan.'
            ], 404);
        }

        // Mark incoming unread messages from this partner as read
        Chat::where('id_pengirim', $partnerId)
            ->where('id_penerima', $authId)
            ->where('status_dibaca', false)
            ->update(['status_dibaca' => true]);

        // Fetch chronological chat history
        $chats = Chat::where(function ($query) use ($authId, $partnerId) {
                $query->where('id_pengirim', $authId)
                      ->where('id_penerima', $partnerId);
            })
            ->orWhere(function ($query) use ($authId, $partnerId) {
                $query->where('id_pengirim', $partnerId)
                      ->where('id_penerima', $authId);
            })
            ->orderBy('created_at', 'asc')
            ->with(['pengirim', 'penerima'])
            ->get();

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Chat history retrieved successfully',
            'data' => $chats
        ], 200);
    }

    /**
     * Read: Get all active conversations (inbox list) for the auth user.
     */
    public function getConversations(Request $request)
    {
        $authId = $request->user()->id;

        // Retrieve all chat logs involving the auth user ordered by newest
        $chats = Chat::where('id_pengirim', $authId)
            ->orWhere('id_penerima', $authId)
            ->orderBy('created_at', 'desc')
            ->get();

        $conversations = collect();
        $grouped = $chats->groupBy(function ($chat) use ($authId) {
            return $chat->id_pengirim === $authId ? $chat->id_penerima : $chat->id_pengirim;
        });

        foreach ($grouped as $partnerId => $partnerChats) {
            $lastChat = $partnerChats->first();
            $partner = User::find($partnerId);

            if ($partner) {
                // Count unread messages sent by this partner to the auth user
                $unreadCount = $partnerChats->where('id_pengirim', $partnerId)
                    ->where('id_penerima', $authId)
                    ->where('status_dibaca', false)
                    ->count();

                $conversations->push([
                    'partner' => $partner,
                    'last_message' => $lastChat,
                    'unread_count' => $unreadCount
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Conversations retrieved successfully',
            'data' => $conversations
        ], 200);
    }

    /**
     * Update: Edit a sent chat message.
     */
    public function updateMessage(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'pesan' => 'required|string|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $chat = Chat::find($id);

        if (!$chat) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => 'Pesan tidak ditemukan.'
            ], 404);
        }

        // Check if the auth user is the sender of the message
        if ($chat->id_pengirim !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'Anda tidak memiliki otorisasi untuk mengubah pesan ini.'
            ], 403);
        }

        $chat->update([
            'pesan' => $request->pesan
        ]);

        $data = $chat->load(['pengirim', 'penerima']);

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Message updated successfully',
            'data' => $data
        ], 200);
    }

    /**
     * Delete: Delete a sent chat message.
     */
    public function deleteMessage(Request $request, $id)
    {
        $chat = Chat::find($id);

        if (!$chat) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => 'Pesan tidak ditemukan.'
            ], 404);
        }

        // Check if the auth user is the sender of the message
        if ($chat->id_pengirim !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'Anda tidak memiliki otorisasi untuk menghapus pesan ini.'
            ], 403);
        }

        $chat->delete();

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Message deleted successfully'
        ], 200);
    }
}
