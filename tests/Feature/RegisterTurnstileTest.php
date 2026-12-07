<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\Auth\TurnstileVerifier;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegisterTurnstileTest extends TestCase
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

    public function test_turnstile_config_disabled_when_site_key_missing(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        $this->getJson('/api/v1/auth/turnstile-config')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.site_key', null);
    }

    public function test_turnstile_config_exposes_site_key_when_configured(): void
    {
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        ]);

        $this->getJson('/api/v1/auth/turnstile-config')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.site_key', '1x00000000000000000000AA');
    }

    public function test_register_without_secret_skips_turnstile_in_testing(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        Http::fake();

        $email = 'noturnstile_'.uniqid('', true).'@ietf.org';
        $response = $this->postJson('/api/v1/register', $this->validPayload($email));

        $response->assertCreated()->assertJsonPath('success', true);
        $this->assertNotNull(Client::query()->where('login_email', $email)->first());
        Http::assertNothingSent();
    }

    public function test_missing_token_rejected_when_secret_configured(): void
    {
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'test-turnstile-secret',
        ]);

        Http::fake();

        $email = 'notoken_'.uniqid('', true).'@ietf.org';
        $before = Client::query()->count();

        $response = $this->postJson('/api/v1/register', $this->validPayload($email));

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['turnstile_token']]);

        $this->assertSame($before, Client::query()->count());
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_invalid_token_rejected_and_no_client_created(): void
    {
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'test-turnstile-secret',
        ]);

        Http::fake([
            TurnstileVerifier::SITEVERIFY_URL => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $email = 'badtoken_'.uniqid('', true).'@ietf.org';
        $before = Client::query()->count();

        $response = $this->postJson('/api/v1/register', array_merge($this->validPayload($email), [
            'turnstile_token' => 'bad-token',
        ]));

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame($before, Client::query()->count());
        $this->assertGuest();
        Http::assertSent(fn ($request) => $request->url() === TurnstileVerifier::SITEVERIFY_URL);
    }

    public function test_valid_token_allows_register(): void
    {
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'test-turnstile-secret',
        ]);

        Http::fake([
            TurnstileVerifier::SITEVERIFY_URL => Http::response([
                'success' => true,
                'challenge_ts' => now()->toIso8601String(),
                'hostname' => 'localhost',
            ], 200),
        ]);

        $email = 'oktoken_'.uniqid('', true).'@ietf.org';

        $response = $this->postJson('/api/v1/register', array_merge($this->validPayload($email), [
            'turnstile_token' => 'good-token',
        ]));

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertNotNull(Client::query()->where('login_email', $email)->first());
        $this->assertAuthenticated();
        Http::assertSent(function ($request) {
            return $request->url() === TurnstileVerifier::SITEVERIFY_URL
                && $request['secret'] === 'test-turnstile-secret'
                && $request['response'] === 'good-token';
        });
    }

    public function test_fail_closed_when_secret_missing_in_production(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        $previousEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            Http::fake();

            $email = 'prod_'.uniqid('', true).'@ietf.org';
            $before = Client::query()->count();

            $response = $this->postJson('/api/v1/register', $this->validPayload($email));

            $response->assertStatus(422)
                ->assertJsonPath('success', false);

            $this->assertSame($before, Client::query()->count());
            Http::assertNothingSent();
        } finally {
            $this->app['env'] = $previousEnv;
        }
    }

    public function test_honeypot_still_short_circuits_before_turnstile(): void
    {
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'test-turnstile-secret',
        ]);

        Http::fake();

        $email = 'honey_'.uniqid('', true).'@ietf.org';
        $before = Client::query()->count();

        $response = $this->postJson('/api/v1/register', array_merge($this->validPayload($email), [
            'website' => 'https://spam.example',
        ]));

        $response->assertOk()
            ->assertJsonPath('data.id', 0);

        $this->assertSame($before, Client::query()->count());
        Http::assertNothingSent();
    }
}
