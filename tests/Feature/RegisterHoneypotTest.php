<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterHoneypotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(string $email): array
    {
        return [
            'type' => 'person',
            'identification' => null,
            'login_email' => $email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'name' => 'Test',
            'surname' => 'User',
            'phone' => null,
            'address_street' => null,
            'address_city' => null,
            'address_province' => null,
            'address_postal_code' => '08001',
            'accept_privacy' => true,
        ];
    }

    public function test_filled_honeypot_does_not_create_client(): void
    {
        $email = 'bot_'.uniqid('', true).'@ietf.org';
        $before = Client::query()->count();

        $response = $this->postJson('/api/v1/register', array_merge($this->validPayload($email), [
            'website' => 'https://spam.example',
        ]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 0);

        $this->assertSame($before, Client::query()->count());
        $this->assertNull(Client::query()->where('login_email', $email)->first());
        $this->assertGuest();
    }

    public function test_empty_honeypot_allows_normal_register(): void
    {
        $email = 'human_'.uniqid('', true).'@ietf.org';

        $response = $this->postJson('/api/v1/register', array_merge($this->validPayload($email), [
            'website' => '',
        ]));

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertNotNull(Client::query()->where('login_email', $email)->first());
        $this->assertAuthenticated();
    }

    public function test_missing_honeypot_allows_normal_register(): void
    {
        $email = 'legacy_'.uniqid('', true).'@ietf.org';

        $response = $this->postJson('/api/v1/register', $this->validPayload($email));

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertNotNull(Client::query()->where('login_email', $email)->first());
    }
}
