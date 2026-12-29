<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\Product;
use App\Services\Payments\Stripe\StripeCheckoutSessionRetriever;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Stripe\Checkout\Session as StripeCheckoutSession;
use Tests\TestCase;

class CheckoutConfirmCostPriceTest extends TestCase
{
    use RefreshDatabase;

    private const COST_PRICE = 12.34;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_public_product_api_does_not_expose_purchase_price(): void
    {
        $product = $this->makeProductWithCost();

        $this->assertArrayNotHasKey('purchase_price', $product->toArray());

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonMissing(['purchase_price' => self::COST_PRICE])
            ->assertJsonPath('success', true);

        $this->assertStringNotContainsString(
            'purchase_price',
            (string) $this->getJson('/api/v1/products/'.$product->id)->getContent()
        );
    }

    public function test_admin_product_api_still_returns_purchase_price(): void
    {
        $this->seed(AdminSeeder::class);
        $product = $this->makeProductWithCost();

        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $this->getJson('/api/v1/admin/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.purchase_price', self::COST_PRICE);
    }

    public function test_stripe_checkout_confirm_does_not_expose_purchase_price(): void
    {
        config([
            'services.stripe.key' => 'pk_test_cost',
            'services.stripe.secret' => 'sk_test_cost',
        ]);

        [$client, $order, $payment] = $this->makeDeferredCheckout(Payment::GATEWAY_STRIPE, 'cs_test_cost_confirm');

        $session = StripeCheckoutSession::constructFrom([
            'id' => 'cs_test_cost_confirm',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => (int) round((float) $payment->amount * 100),
            'metadata' => ['payment_id' => (string) $payment->id],
            'payment_intent' => 'pi_test_cost',
        ]);

        $this->mock(StripeCheckoutSessionRetriever::class, function ($mock) use ($session): void {
            $mock->shouldReceive('retrieve')
                ->once()
                ->with('cs_test_cost_confirm')
                ->andReturn($session);
        });

        $this->actingAs($client, 'web');
        $response = $this->postJson('/api/v1/payments/stripe/checkout/confirm', [
            'session_id' => 'cs_test_cost_confirm',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_payment', true)
            ->assertJsonPath('data.order.id', $order->id);

        $this->assertConfirmJsonHidesCost($response->getContent());
        $this->assertArrayNotHasKey('lines', $response->json('data.order') ?? []);
        $this->assertArrayNotHasKey('purchase_price', $response->json('data.order') ?? []);
    }

    public function test_revolut_checkout_confirm_does_not_expose_purchase_price(): void
    {
        config([
            'services.revolut.api_key' => 'sk_test_revolut_cost',
            'services.revolut.sandbox' => true,
        ]);

        [$client, $order, $payment] = $this->makeDeferredCheckout(Payment::GATEWAY_REVOLUT, 'ord_revolut_cost_1');

        Http::fake([
            'https://sandbox-merchant.revolut.com/api/orders/ord_revolut_cost_1' => Http::response([
                'id' => 'ord_revolut_cost_1',
                'state' => 'completed',
            ], 200),
        ]);

        $this->actingAs($client, 'web');
        $response = $this->postJson('/api/v1/payments/revolut/checkout/confirm', [
            'revolut_payment' => $payment->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_payment', true)
            ->assertJsonPath('data.order.id', $order->id);

        $this->assertConfirmJsonHidesCost($response->getContent());
        $this->assertArrayNotHasKey('lines', $response->json('data.order') ?? []);
        $this->assertArrayNotHasKey('purchase_price', $response->json('data.order') ?? []);
    }

    private function makeProductWithCost(): Product
    {
        $category = $this->createProductCategoryForTests('cat_cost_'.uniqid(), 'Cost category');

        return $this->createProductForTests($category->id, 'COST-'.uniqid(), 'Cost product', null, [
            'price' => 25.00,
            'purchase_price' => self::COST_PRICE,
            'stock' => 10,
        ]);
    }

    /**
     * @return array{0: Client, 1: Order, 2: Payment}
     */
    private function makeDeferredCheckout(string $gateway, string $gatewayReference): array
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'buyer_cost_'.uniqid('', true).'@ietf.org',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $product = $this->makeProductWithCost();

        $order = Order::query()->create([
            'client_id' => $client->id,
            'kind' => Order::KIND_CART,
            'status' => null,
            'installation_requested' => false,
            'shipping_price' => 9.00,
        ]);

        OrderLine::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'pack_id' => null,
            'quantity' => 1,
            'unit_price' => 25.00,
            'offer' => null,
            'keys_all_same' => false,
            'extra_keys_qty' => 0,
            'extra_key_unit_price' => null,
            'is_included' => true,
        ]);

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'amount' => 34.00,
            'payment_method' => $gateway === Payment::GATEWAY_REVOLUT ? Payment::METHOD_REVOLUT : Payment::METHOD_CARD,
            'status' => Payment::STATUS_PENDING,
            'gateway' => $gateway,
            'currency' => 'EUR',
            'gateway_reference' => $gatewayReference,
        ]);

        return [$client, $order, $payment];
    }

    private function assertConfirmJsonHidesCost(string $content): void
    {
        $this->assertStringNotContainsString('purchase_price', $content);
        $this->assertStringNotContainsString((string) self::COST_PRICE, $content);
    }
}
