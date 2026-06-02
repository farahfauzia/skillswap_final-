<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $currentUser;
    private string $token;
    private Skill $php;
    private Skill $laravel;
    private Skill $react;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create current user & log in
        $this->currentUser = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);

        $this->token = auth('api')->login($this->currentUser);

        // 2. Create master skills
        $this->php = Skill::create(['nama_skill' => 'PHP']);
        $this->laravel = Skill::create(['nama_skill' => 'Laravel']);
        $this->react = Skill::create(['nama_skill' => 'React']);

        // 3. Create potential partner users
        // Alice: can teach PHP (bisa), wants to learn React (belajar)
        $alice = User::create([
            'name' => 'Alice Smith',
            'email' => 'alice@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);
        $alice->skills()->sync([
            $this->php->id => ['tipe' => 'bisa'],
            $this->react->id => ['tipe' => 'belajar']
        ]);

        // Bob: can teach Laravel (bisa), wants to learn PHP (belajar)
        $bob = User::create([
            'name' => 'Bob Builder',
            'email' => 'bob@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);
        $bob->skills()->sync([
            $this->laravel->id => ['tipe' => 'bisa'],
            $this->php->id => ['tipe' => 'belajar']
        ]);

        // Charlie: can teach React (bisa)
        $charlie = User::create([
            'name' => 'Charlie Chaplin',
            'email' => 'charlie@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user'
        ]);
        $charlie->skills()->sync([
            $this->react->id => ['tipe' => 'bisa']
        ]);

        // Admin User: can teach PHP (bisa) but role is admin, should be excluded
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin'
        ]);
        $admin->skills()->sync([
            $this->php->id => ['tipe' => 'bisa']
        ]);
    }

    /**
     * Helper to perform authenticated GET requests.
     */
    private function authGet(string $uri, array $query = [])
    {
        return $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->json('GET', $uri, $query);
    }

    /**
     * Test retrieving all partners without any filter.
     * Should return Alice, Bob, and Charlie (excludes self and Admin).
     */
    public function test_search_partners_no_filter(): void
    {
        $response = $this->authGet('/api/partners');

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(3, $data);
        
        $names = collect($data)->pluck('name')->all();
        $this->assertContains('Alice Smith', $names);
        $this->assertContains('Bob Builder', $names);
        $this->assertContains('Charlie Chaplin', $names);
        $this->assertNotContains('John Doe', $names);
        $this->assertNotContains('Admin User', $names);
    }

    /**
     * Test searching partners by name.
     */
    public function test_search_partners_by_name(): void
    {
        // Search "Alice"
        $response = $this->authGet('/api/partners', ['search' => 'Alice']);
        $response->assertStatus(200);
        $data = $response->json('data');
        
        $this->assertCount(1, $data);
        $this->assertEquals('Alice Smith', $data[0]['name']);

        // Search "Builder"
        $response = $this->authGet('/api/partners', ['search' => 'Builder']);
        $response->assertStatus(200);
        $data = $response->json('data');
        
        $this->assertCount(1, $data);
        $this->assertEquals('Bob Builder', $data[0]['name']);
    }

    /**
     * Test filtering partners by skill they can teach ('bisa').
     */
    public function test_filter_partners_by_bisa_skill(): void
    {
        // Filter by PHP (Alice can teach PHP, Admin can too but Admin is excluded)
        $response = $this->authGet('/api/partners', ['bisa_skill' => $this->php->id]);
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('Alice Smith', $data[0]['name']);

        // Filter by React (Charlie can teach React)
        $response = $this->authGet('/api/partners', ['bisa_skill' => $this->react->id]);
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('Charlie Chaplin', $data[0]['name']);
    }

    /**
     * Test filtering partners by skill they want to learn ('belajar').
     */
    public function test_filter_partners_by_belajar_skill(): void
    {
        // Filter by PHP (Bob wants to learn PHP)
        $response = $this->authGet('/api/partners', ['belajar_skill' => $this->php->id]);
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('Bob Builder', $data[0]['name']);

        // Filter by React (Alice wants to learn React)
        $response = $this->authGet('/api/partners', ['belajar_skill' => $this->react->id]);
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('Alice Smith', $data[0]['name']);
    }

    /**
     * Test filtering using comma-separated values for multiple skills.
     */
    public function test_filter_partners_by_multiple_bisa_skills(): void
    {
        // Filter by PHP or Laravel (Alice teaches PHP, Bob teaches Laravel)
        $skillIds = implode(',', [$this->php->id, $this->laravel->id]);
        $response = $this->authGet('/api/partners', ['bisa_skill' => $skillIds]);
        
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(2, $data);
        $names = collect($data)->pluck('name')->all();
        $this->assertContains('Alice Smith', $names);
        $this->assertContains('Bob Builder', $names);
    }
}
