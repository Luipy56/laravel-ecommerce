<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientConsent;
use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalConsentsTest extends TestCase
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
    private function registerPayload(string $email, bool $privacy = true, bool $marketing = false): array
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
            'accept_privacy' => $privacy,
            'accept_marketing' => $marketing,
        ];
    }

    private function makeClientWithCart(): Client
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'buyer_'.uniqid('', true).'@ietf.org',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat_'.uniqid(), 'Category');
        $product = $this->createProductForTests($category->id, 'p_'.uniqid(), 'Product', null, [
            'price' => 25.00,
            'stock' => 10,
        ]);

        $cart = Order::query()->create([
            'client_id' => $client->id,
            'kind' => Order::KIND_CART,
            'status' => null,
            'installation_requested' => false,
        ]);

        OrderLine::query()->create([
            'order_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 25.00,
        ]);

        return $client;
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(bool $acceptTerms = true): array
    {
        return [
            'payment_method' => 'card',
            'shipping_street' => 'Carrer 1',
            'shipping_city' => 'Barcelona',
            'shipping_province' => '',
            'shipping_postal_code' => '08001',
            'shipping_note' => '',
            'installation_street' => '',
            'installation_city' => '',
            'installation_postal_code' => '',
            'installation_note' => '',
            'accept_terms_of_sale' => $acceptTerms,
        ];
    }

    public function test_register_rejects_without_privacy_acceptance(): void
    {
        $email = 'noprivacy_'.uniqid('', true).'@ietf.org';

        $response = $this->postJson('/api/v1/register', $this->registerPayload($email, privacy: false));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['accept_privacy']);
        $this->assertNull(Client::query()->where('login_email', $email)->first());
    }

    public function test_register_records_privacy_and_optional_marketing_consents(): void
    {
        config(['app.privacy_policy_version' => '2026-12-07']);

        $email = 'consent_'.uniqid('', true).'@ietf.org';
        $response = $this->postJson('/api/v1/register', $this->registerPayload($email, privacy: true, marketing: true));

        $response->assertCreated();
        $client = Client::query()->where('login_email', $email)->firstOrFail();

        $this->assertTrue(
            ClientConsent::query()
                ->where('client_id', $client->id)
                ->where('type', 'privacy_policy')
                ->where('version', '2026-12-07')
                ->where('accepted', true)
                ->exists()
        );
        $this->assertTrue(
            ClientConsent::query()
                ->where('client_id', $client->id)
                ->where('type', 'marketing')
                ->where('accepted', true)
                ->exists()
        );
        $this->assertFalse(
            ClientConsent::query()
                ->where('client_id', $client->id)
                ->where('type', 'terms_of_sale')
                ->exists()
        );
    }

    public function test_checkout_rejects_without_terms_of_sale_acceptance(): void
    {
        config([
            'payments.allow_simulated' => true,
            'app.debug' => true,
            'services.stripe.key' => 'pk_test_x',
            'services.stripe.secret' => 'sk_test_x',
        ]);

        $client = $this->makeClientWithCart();
        $payload = $this->checkoutPayload(acceptTerms: false);
        unset($payload['accept_terms_of_sale']);

        $this->actingAs($client, 'web');
        $response = $this->postJson('/api/v1/orders/checkout', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['accept_terms_of_sale']);
        $this->assertSame(0, ClientConsent::query()->where('client_id', $client->id)->where('type', 'terms_of_sale')->count());
        $this->assertSame(
            1,
            Order::query()->where('client_id', $client->id)->where('kind', Order::KIND_CART)->count()
        );
    }

    public function test_checkout_records_terms_of_sale_consent_when_accepted(): void
    {
        config([
            'payments.allow_simulated' => true,
            'app.debug' => true,
            'services.stripe.key' => 'pk_test_x',
            'services.stripe.secret' => 'sk_test_x',
            'app.terms_of_sale_version' => '2026-12-07-terms',
        ]);

        $client = $this->makeClientWithCart();

        $this->actingAs($client, 'web');
        $response = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload(acceptTerms: true));

        $response->assertCreated();
        $consent = ClientConsent::query()
            ->where('client_id', $client->id)
            ->where('type', 'terms_of_sale')
            ->first();
        $this->assertNotNull($consent);
        $this->assertTrue($consent->accepted);
        $this->assertSame('2026-12-07-terms', $consent->version);
    }
}
