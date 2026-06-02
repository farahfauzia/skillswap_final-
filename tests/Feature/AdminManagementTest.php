<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $superadmin;
    protected $adminData;

    protected function setUp(): void
    {
        parent::setUp();
        // Create a superadmin user (assume role 'superadmin' exists)
        $this->superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->adminData = [
            'name' => 'New Admin',
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ];
    }

    public function test_superadmin_can_create_admin()
    {
        $response = $this->actingAs($this->superadmin, 'api')
            ->postJson('/api/admins', $this->adminData);
        $response->assertStatus(201)
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('users', [
            'email' => $this->adminData['email'],
            'role' => 'admin',
        ]);
    }

    public function test_superadmin_can_list_admins()
    {
        // Create a couple of admins first
        User::factory()->count(2)->create(['role' => 'admin']);
        $response = $this->actingAs($this->superadmin, 'api')
            ->getJson('/api/admins');
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    public function test_superadmin_can_update_admin_status()
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $payload = ['status' => 'suspended'];
        $response = $this->actingAs($this->superadmin, 'api')
            ->putJson("/api/admins/{$admin->id}", $payload);
        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'suspended');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'suspended']);
    }

    public function test_superadmin_can_delete_admin()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($this->superadmin, 'api')
            ->deleteJson("/api/admins/{$admin->id}");
        $response->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);
    }

    public function test_validation_failure_when_creating_admin()
    {
        // Missing email and password
        $payload = ['name' => 'Bad Admin'];
        $response = $this->actingAs($this->superadmin, 'api')
            ->postJson('/api/admins', $payload);
        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
?>
