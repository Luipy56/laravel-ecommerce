<?php

namespace Tests\Feature;

use App\Models\Admin;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(array $overrides = []): Admin
    {
        return Admin::query()->create(array_merge([
            'username' => 'ops_'.uniqid('', true),
            'password' => 'Unique-Operator-99',
            'is_active' => true,
        ], $overrides));
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $admin = $this->makeAdmin(['is_active' => false]);

        $this->postJson('/api/v1/admin/login', [
            'username' => $admin->username,
            'password' => 'Unique-Operator-99',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertGuest('admin');
        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
    }

    public function test_active_admin_can_still_login_and_call_admin_api(): void
    {
        $admin = $this->makeAdmin();

        $this->postJson('/api/v1/admin/login', [
            'username' => $admin->username,
            'password' => 'Unique-Operator-99',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->getJson('/api/v1/admin/settings')->assertOk();
        $this->getJson('/api/v1/reports/summary')->assertOk();
    }

    public function test_existing_session_cannot_use_admin_api_after_deactivation(): void
    {
        $admin = $this->makeAdmin();

        $this->postJson('/api/v1/admin/login', [
            'username' => $admin->username,
            'password' => 'Unique-Operator-99',
        ])->assertOk();

        $this->getJson('/api/v1/admin/settings')->assertOk();
        $this->getJson('/api/v1/admin/admins')->assertOk();
        $this->getJson('/api/v1/reports/summary')->assertOk();

        $admin->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
        $this->getJson('/api/v1/admin/admins')->assertStatus(401);
        $this->getJson('/api/v1/reports/summary')->assertStatus(401);
        $this->postJson('/api/v1/admin/logout')->assertStatus(401);
        $this->assertGuest('admin');
    }

    public function test_operator_deactivation_revokes_the_target_admin_session(): void
    {
        $this->seed(AdminSeeder::class);
        $target = $this->makeAdmin(['username' => 'target-ops']);

        $this->postJson('/api/v1/admin/login', [
            'username' => $target->username,
            'password' => 'Unique-Operator-99',
        ])->assertOk();
        $this->getJson('/api/v1/admin/settings')->assertOk();

        $this->postJson('/api/v1/admin/logout')->assertOk();

        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $this->putJson("/api/v1/admin/admins/{$target->id}", [
            'username' => $target->username,
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->postJson('/api/v1/admin/logout')->assertOk();

        $this->postJson('/api/v1/admin/login', [
            'username' => $target->username,
            'password' => 'Unique-Operator-99',
        ])->assertStatus(422);

        $target->refresh();
        $this->assertFalse($target->is_active);

        $this->actingAs($target, 'admin');
        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
        $this->assertGuest('admin');
    }

    public function test_soft_delete_deactivates_admin_and_blocks_later_api_use(): void
    {
        $this->seed(AdminSeeder::class);
        $target = $this->makeAdmin(['username' => 'delete-ops']);

        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $this->deleteJson("/api/v1/admin/admins/{$target->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $target->refresh();
        $this->assertFalse($target->is_active);

        $this->actingAs($target, 'admin');
        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
        $this->assertGuest('admin');
    }
}
