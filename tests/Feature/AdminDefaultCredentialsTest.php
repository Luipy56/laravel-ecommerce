<?php

namespace Tests\Feature;

use App\Models\Admin;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDefaultCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_testing_environment_still_allows_seeded_admin_login(): void
    {
        $this->seed(AdminSeeder::class);

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'admin',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/admin/settings')->assertOk();
    }

    public function test_staging_rejects_default_operator_login_and_admin_api(): void
    {
        $this->seed(AdminSeeder::class);
        $this->app['env'] = 'staging';

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'admin',
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
    }

    public function test_staging_rejects_existing_session_when_account_still_uses_default_password(): void
    {
        $this->seed(AdminSeeder::class);

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'admin',
        ])->assertOk();

        $this->getJson('/api/v1/admin/settings')->assertOk();

        $this->app['env'] = 'staging';

        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
        $this->assertGuest('admin');
    }

    public function test_staging_accepts_unique_operator_credentials(): void
    {
        Admin::query()->create([
            'username' => 'ops',
            'password' => 'Unique-Operator-99',
            'is_active' => true,
        ]);
        $this->app['env'] = 'staging';

        $this->postJson('/api/v1/admin/login', [
            'username' => 'ops',
            'password' => 'Unique-Operator-99',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.username', 'ops');

        $this->getJson('/api/v1/admin/settings')->assertOk();
    }

    public function test_dev_auto_login_is_unavailable_outside_local(): void
    {
        $this->seed(AdminSeeder::class);
        config(['app.admin_auto_login' => true]);

        $this->postJson('/api/v1/admin/dev-auto-login')->assertNotFound();

        $this->app['env'] = 'staging';
        $this->postJson('/api/v1/admin/dev-auto-login')->assertNotFound();
        $this->getJson('/api/v1/admin/settings')->assertStatus(401);
    }

    public function test_dev_auto_login_works_on_local_when_enabled(): void
    {
        $this->seed(AdminSeeder::class);
        $this->app['env'] = 'local';
        config(['app.admin_auto_login' => true]);

        $this->postJson('/api/v1/admin/dev-auto-login')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.username', 'admin');

        $this->getJson('/api/v1/admin/settings')->assertOk();
    }
}
