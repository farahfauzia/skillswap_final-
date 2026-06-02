<?php

namespace Tests\Feature;

use App\Models\RequestSession;
use App\Models\Skill;
use App\Models\StatusRequest;
use App\Models\User;
use App\Notifications\SessionRequestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RequestSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $user1;
    private User $user2;
    private User $user3;
    private Skill $skill;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create users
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

        // 2. Create a master skill
        $this->skill = Skill::create(['nama_skill' => 'PHP Laravel']);
    }

    /**
     * Helper to perform authenticated requests.
     */
    private function authRequest(User $user, string $method, string $uri, array $data = [])
    {
        // Set the user on the jwt guard explicitly to clear previous cache
        auth('api')->setUser($user);
        
        $token = auth('api')->login($user);

        return $this->withHeader('Authorization', 'Bearer ' . $token)
            ->json($method, $uri, $data);
    }

    /**
     * Test sending collaboration request successfully.
     */
    public function test_send_request_success(): void
    {
        Notification::fake();

        $response = $this->authRequest($this->user1, 'POST', '/api/request-sessions', [
            'id_penerima' => $this->user2->id,
            'id_skill' => $this->skill->id,
            'pesan_tambahan' => 'Mari belajar bersama!',
            'waktu_pertemuan' => '2026-06-01 15:00:00',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'status' => 201,
                'message' => 'Request session sent successfully',
                'data' => [
                    'id_pengirim' => $this->user1->id,
                    'id_penerima' => $this->user2->id,
                    'id_skill' => $this->skill->id,
                    'id_status' => 1, // pending
                    'pesan_tambahan' => 'Mari belajar bersama!'
                ]
            ]);

        // Assert database record exists
        $this->assertDatabaseHas('request_sessions', [
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'id_skill' => $this->skill->id,
            'id_status' => 1
        ]);

        // Assert notification was sent to user2
        Notification::assertSentTo(
            $this->user2,
            SessionRequestNotification::class,
            function ($notification) {
                return $notification->type === 'new_request';
            }
        );
    }

    /**
     * Test sending request validation failure (e.g. requesting self).
     */
    public function test_send_request_to_self_fails(): void
    {
        $response = $this->authRequest($this->user1, 'POST', '/api/request-sessions', [
            'id_penerima' => $this->user1->id, // self
            'id_skill' => $this->skill->id,
            'waktu_pertemuan' => '2026-06-01 15:00:00',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed'
            ]);
    }

    /**
     * Test retrieving incoming and outgoing requests.
     */
    public function test_get_incoming_and_outgoing_requests(): void
    {
        // Setup a request from user1 to user2
        $requestSession = RequestSession::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'id_skill' => $this->skill->id,
            'id_status' => 1, // pending
            'waktu_pertemuan' => '2026-06-01 15:00:00'
        ]);

        // 1. Get incoming for user2
        $response = $this->authRequest($this->user2, 'GET', '/api/request-sessions/incoming');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->user1->id, $data[0]['pengirim']['id']);

        // 2. Get outgoing for user1
        $response = $this->authRequest($this->user1, 'GET', '/api/request-sessions/outgoing');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->user2->id, $data[0]['penerima']['id']);
    }

    /**
     * Test responding (accepting) request successfully.
     */
    public function test_respond_request_accept_success(): void
    {
        Notification::fake();

        // Create a request from user1 to user2
        $requestSession = RequestSession::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'id_skill' => $this->skill->id,
            'id_status' => 1, // pending
            'waktu_pertemuan' => '2026-06-01 15:00:00'
        ]);

        // User2 accepts request
        $response = $this->authRequest($this->user2, 'PUT', "/api/request-sessions/{$requestSession->id}/respond", [
            'status' => 'accepted'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'Request session accepted successfully',
                'data' => [
                    'id_status' => 2 // accepted
                ]
            ]);

        $this->assertDatabaseHas('request_sessions', [
            'id' => $requestSession->id,
            'id_status' => 2
        ]);

        // Assert update notification sent back to sender (user1)
        Notification::assertSentTo(
            $this->user1,
            SessionRequestNotification::class,
            function ($notification) {
                return $notification->type === 'status_updated';
            }
        );
    }

    /**
     * Test responding (rejecting) request successfully.
     */
    public function test_respond_request_reject_success(): void
    {
        // Create a request from user1 to user2
        $requestSession = RequestSession::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'id_skill' => $this->skill->id,
            'id_status' => 1, // pending
            'waktu_pertemuan' => '2026-06-01 15:00:00'
        ]);

        // User2 rejects request
        $response = $this->authRequest($this->user2, 'PUT', "/api/request-sessions/{$requestSession->id}/respond", [
            'status' => 'rejected'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'Request session rejected successfully',
                'data' => [
                    'id_status' => 3 // rejected
                ]
            ]);

        $this->assertDatabaseHas('request_sessions', [
            'id' => $requestSession->id,
            'id_status' => 3
        ]);
    }

    /**
     * Test responding to request unauthorized failure (user A responding to user B's request).
     */
    public function test_respond_request_unauthorized_fails(): void
    {
        // Create a request from user1 to user2
        $requestSession = RequestSession::create([
            'id_pengirim' => $this->user1->id,
            'id_penerima' => $this->user2->id,
            'id_skill' => $this->skill->id,
            'id_status' => 1, // pending
            'waktu_pertemuan' => '2026-06-01 15:00:00'
        ]);

        // User3 (Bob) tries to respond to user2's request
        $response = $this->authRequest($this->user3, 'PUT', "/api/request-sessions/{$requestSession->id}/respond", [
            'status' => 'accepted'
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'status' => 403,
                'message' => 'Anda tidak memiliki otorisasi untuk menanggapi request ini.'
            ]);
    }
}
