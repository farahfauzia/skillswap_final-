<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a user and authenticate using JWT
        $this->user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);

        $this->token = auth('api')->login($this->user);
    }

    /**
     * Helper to perform authenticated requests.
     */
    private function authRequest(string $method, string $uri, array $data = [])
    {
        return $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->json($method, $uri, $data);
    }

    /**
     * Test fetching empty master skills.
     */
    public function test_get_master_skills_empty(): void
    {
        $response = $this->authRequest('GET', '/api/skills');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'Skills retrieved successfully',
                'data' => []
            ]);
    }

    /**
     * Test creating a master skill.
     */
    public function test_create_master_skill(): void
    {
        $response = $this->authRequest('POST', '/api/skills', [
            'nama_skill' => 'Laravel'
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'status' => 201,
                'message' => 'Skill created successfully',
                'data' => [
                    'nama_skill' => 'Laravel'
                ]
            ]);

        $this->assertDatabaseHas('skills', [
            'nama_skill' => 'Laravel'
        ]);
    }

    /**
     * Test creating a master skill validation failure.
     */
    public function test_create_master_skill_validation_fails(): void
    {
        // 1. Missing nama_skill
        $response = $this->authRequest('POST', '/api/skills', []);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed'
            ]);

        // 2. Duplicate nama_skill
        Skill::create(['nama_skill' => 'PHP']);

        $response = $this->authRequest('POST', '/api/skills', [
            'nama_skill' => 'PHP'
        ]);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed'
            ]);
    }

    /**
     * Test getting user skills when none are assigned.
     */
    public function test_get_user_skills_empty(): void
    {
        $response = $this->authRequest('GET', '/api/user/skills');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'User skills retrieved successfully',
                'data' => []
            ]);
    }

    /**
     * Test syncing user skills successfully.
     */
    public function test_sync_user_skills_success(): void
    {
        $skill1 = Skill::create(['nama_skill' => 'PHP']);
        $skill2 = Skill::create(['nama_skill' => 'Laravel']);

        $response = $this->authRequest('POST', '/api/user/skills', [
            'skills' => [
                [
                    'id_skill' => $skill1->id,
                    'tipe' => 'bisa'
                ],
                [
                    'id_skill' => $skill2->id,
                    'tipe' => 'belajar'
                ]
            ]
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 200,
                'message' => 'User skills updated successfully'
            ]);

        // Assert database pivot records
        $this->assertDatabaseHas('user_skills', [
            'id_user' => $this->user->id,
            'id_skill' => $skill1->id,
            'tipe' => 'bisa'
        ]);

        $this->assertDatabaseHas('user_skills', [
            'id_user' => $this->user->id,
            'id_skill' => $skill2->id,
            'tipe' => 'belajar'
        ]);
    }

    /**
     * Test syncing user skills validation failure.
     */
    public function test_sync_user_skills_validation_fails(): void
    {
        // 1. Missing skills array
        $response = $this->authRequest('POST', '/api/user/skills', []);
        $response->assertStatus(422);

        // 2. Invalid skill ID
        $response = $this->authRequest('POST', '/api/user/skills', [
            'skills' => [
                [
                    'id_skill' => 999, // Non-existent skill
                    'tipe' => 'bisa'
                ]
            ]
        ]);
        $response->assertStatus(422);

        // 3. Invalid tipe
        $skill = Skill::create(['nama_skill' => 'VueJS']);
        $response = $this->authRequest('POST', '/api/user/skills', [
            'skills' => [
                [
                    'id_skill' => $skill->id,
                    'tipe' => 'expert' // Invalid type (must be 'bisa' or 'belajar')
                ]
            ]
        ]);
        $response->assertStatus(422);
    }
}
