<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $user1;
    private User $user2;
    private User $user3;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->user1 = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);

        $this->user2 = User::create([
            'name' => 'Alice Smith',
            'email' => 'alice@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);

        $this->user3 = User::create([
            'name' => 'Bob Builder',
            'email' => 'bob@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);
    }

    /**
     * Helper to perform authenticated requests.
     */
    private function authRequest(User $user, string $method, string $uri, array $data = [])
    {
        auth('api')->setUser($user);
        $token = auth('api')->login($user);

        return $this->withHeader('Authorization', 'Bearer ' . $token)
            ->json($method, $uri, $data);
    }

    /**
     * Test sending chat message successfully (Create).
     */
    public function test_send_message_success(): void
    {
        $response = $this->authRequest($this->user1, 'POST', '/api/chats', [
            'id_penerima' => $this->user2->id,
            'pesan' => 'Halo Alice!'
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'status' => 201,
                'message' => 'Message sent successfully',
                'data' => [
                    'id_pengirim' => $this->user1->id,
                    'id_penerima' => $this->user2->id,
                    'pesan' => 'Halo Alice!',
                    'status_dibaca' => false
                ]
            ]);

        $this->assertDatabaseHas('chats', [
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'pesan' => 'Halo Alice!',
            'status_dibaca' => false
        ]);
    }

    /**
     * Test sending message to self fails.
     */
    public function test_send_message_to_self_fails(): void
    {
        $response = $this->authRequest($this->user1, 'POST', '/api/chats', [
            'id_penerima' => $this->user1->id,
            'pesan' => 'Halo Diriku!'
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed'
            ]);
    }

    /**
     * Test retrieving chat history (Read) and auto-marking as read.
     */
    public function test_get_chat_history_and_mark_read(): void
    {
        // Setup messages: Alice (user2) sends message to John (user1)
        $chat = Chat::create([
            'id_pengirim' => $this->user2->id,
            'id_penerima' => $this->user1->id,
            'pesan' => 'Hai John!',
            'status_dibaca' => false
        ]);

        // John (user1) gets chat history with Alice (user2)
        $response = $this->authRequest($this->user1, 'GET', "/api/chats/{$this->user2->id}");

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('Hai John!', $data[0]['pesan']);

        // Check if message is now marked as read in database
        $this->assertDatabaseHas('chats', [
            'id' => $chat->id,
            'status_dibaca' => true
        ]);
    }

    /**
     * Test retrieving active conversations (Read / Inbox list).
     */
    public function test_get_conversations_inbox(): void
    {
        // 1. User2 sends unread message to User1
        Chat::create([
            'id_pengirim' => $this->user2->id,
            'id_penerima' => $this->user1->id,
            'pesan' => 'Pesan belum dibaca',
            'status_dibaca' => false
        ]);

        // 2. User1 sends message to User3
        Chat::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user3->id,
            'pesan' => 'Pesan keluar',
            'status_dibaca' => false
        ]);

        // Get inbox list for User1
        $response = $this->authRequest($this->user1, 'GET', '/api/chats/conversations');
        $response->assertStatus(200);
        $data = $response->json('data');

        // Should have 2 conversations: with User2 (Alice) and User3 (Bob)
        $this->assertCount(2, $data);

        // Find conversation with Alice
        $aliceConv = collect($data)->first(function ($conv) {
            return $conv['partner']['id'] === $this->user2->id;
        });

        $this->assertNotNull($aliceConv);
        $this->assertEquals(1, $aliceConv['unread_count']);
        $this->assertEquals('Pesan belum dibaca', $aliceConv['last_message']['pesan']);
    }

    /**
     * Test updating a sent chat message (Update).
     */
    public function test_update_message_success(): void
    {
        $chat = Chat::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'pesan' => 'Pesan awal',
            'status_dibaca' => false
        ]);

        // User1 edits his message
        $response = $this->authRequest($this->user1, 'PUT', "/api/chats/{$chat->id}", [
            'pesan' => 'Pesan yang diedit'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'Message updated successfully',
                'data' => [
                    'pesan' => 'Pesan yang diedit'
                ]
            ]);

        $this->assertDatabaseHas('chats', [
            'id' => $chat->id,
            'pesan' => 'Pesan yang diedit'
        ]);
    }

    /**
     * Test updating other user's message fails (Otorisasi).
     */
    public function test_update_message_unauthorized_fails(): void
    {
        $chat = Chat::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'pesan' => 'Pesan John',
            'status_dibaca' => false
        ]);

        // Alice (user2) tries to edit John's message
        $response = $this->authRequest($this->user2, 'PUT', "/api/chats/{$chat->id}", [
            'pesan' => 'Coba edit'
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'status' => 403,
                'message' => 'Anda tidak memiliki otorisasi untuk mengubah pesan ini.'
            ]);
    }

    /**
     * Test deleting a sent chat message (Delete).
     */
    public function test_delete_message_success(): void
    {
        $chat = Chat::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'pesan' => 'Pesan akan dihapus',
            'status_dibaca' => false
        ]);

        // User1 deletes the message
        $response = $this->authRequest($this->user1, 'DELETE', "/api/chats/{$chat->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'Message deleted successfully'
            ]);

        $this->assertDatabaseMissing('chats', [
            'id' => $chat->id
        ]);
    }

    /**
     * Test deleting other user's message fails (Otorisasi).
     */
    public function test_delete_message_unauthorized_fails(): void
    {
        $chat = Chat::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'pesan' => 'Pesan John',
            'status_dibaca' => false
        ]);

        // Alice (user2) tries to delete John's message
        $response = $this->authRequest($this->user2, 'DELETE', "/api/chats/{$chat->id}");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'status' => 403,
                'message' => 'Anda tidak memiliki otorisasi untuk menghapus pesan ini.'
            ]);
    }
}
