<?php

namespace Tests\Feature;

use App\Models\Client;
use Database\Seeders\AdminSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class InactiveClientAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function makeClient(array $overrides = []): Client
    {
        return Client::query()->create(array_merge([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'inactive_'.uniqid('', true).'@ietf.org',
            'password' => 'Password123!',
            'is_active' => true,
            'email_verified_at' => now(),
        ], $overrides));
    }

    public function test_inactive_client_cannot_password_login(): void
    {
        $client = $this->makeClient(['is_active' => false]);

        $this->postJson('/api/v1/login', [
            'login_email' => $client->login_email,
            'password' => 'Password123!',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('auth.account_inactive'));

        $this->assertGuest('web');
        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('data', null);
    }

    public function test_active_client_can_still_password_login(): void
    {
        $client = $this->makeClient();

        $this->postJson('/api/v1/login', [
            'login_email' => $client->login_email,
            'password' => 'Password123!',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertAuthenticatedAs($client, 'web');
    }

    public function test_existing_session_cannot_use_storefront_after_deactivation(): void
    {
        $client = $this->makeClient();

        $this->postJson('/api/v1/login', [
            'login_email' => $client->login_email,
            'password' => 'Password123!',
        ])->assertOk();

        $this->getJson('/api/v1/profile')->assertOk();
        $this->getJson('/api/v1/profile/export')->assertOk();

        $client->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('data', null);
        $this->getJson('/api/v1/profile')->assertStatus(401);
        $this->getJson('/api/v1/profile/export')->assertStatus(401);
        $this->getJson('/api/v1/orders')->assertStatus(401);
        $this->postJson('/api/v1/orders/checkout', [])->assertStatus(401);
    }

    public function test_admin_deactivation_rotates_remember_token(): void
    {
        $this->seed(AdminSeeder::class);
        $client = $this->makeClient();
        $client->forceFill(['remember_token' => 'remember-before-deactivation'])->save();

        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $this->putJson("/api/v1/admin/clients/{$client->id}", [
            'type' => 'person',
            'login_email' => $client->login_email,
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $client->refresh();
        $this->assertFalse($client->is_active);
        $this->assertNotSame('remember-before-deactivation', $client->remember_token);
        $this->assertNotEmpty($client->remember_token);
    }

    public function test_inactive_client_cannot_request_or_complete_password_reset(): void
    {
        Notification::fake();
        $client = $this->makeClient(['is_active' => false]);

        $this->postJson('/api/v1/forgot-password', [
            'login_email' => $client->login_email,
        ])->assertStatus(422);

        Notification::assertNothingSent();

        $token = Password::broker('clients')->createToken($client);
        $this->postJson('/api/v1/reset-password', [
            'token' => $token,
            'login_email' => $client->login_email,
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('Password123!', $client->fresh()->password));
        Notification::assertNotSentTo($client, ResetPassword::class);
    }
}
