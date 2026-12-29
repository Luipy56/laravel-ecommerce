<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Services\Payments\PaymentCompletionService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutExcludedCartLinesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        config([
            'payments.checkout_demo_skip_payment' => true,
            'payments.allow_simulated' => false,
            'app.debug' => true,
            'payments.checkout_method_keys' => ['card'],
            'services.stripe.key' => '',
            'services.stripe.secret' => '',
        ]);
    }

    public function test_checkout_omits_unchecked_lines_from_the_paid_order(): void
    {
        [$client, $cart, $included, $excluded] = $this->makeClientCartWithIncludedAndExcludedLines();

        $this->actingAs($client, 'web');
        $response = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload());

        $response->assertCreated();
        $orderId = (int) $response->json('data.id');
        $this->assertSame($cart->id, $orderId);

        $order = Order::query()->findOrFail($orderId);
        $this->assertSame(Order::KIND_ORDER, $order->kind);
        $this->assertEqualsCanonicalizing(
            [$included->product_id],
            $order->lines()->pluck('product_id')->all()
        );
        $this->assertFalse($order->lines()->where('product_id', $excluded->product_id)->exists());

        $payment = $order->payments()->latest('id')->first();
        $this->assertNotNull($payment);
        $this->assertEqualsWithDelta((float) $order->fresh()->grand_total, (float) $payment->amount, 0.001);
        $this->assertEqualsWithDelta(25.00 + (float) $order->shipping_price, (float) $payment->amount, 0.001);

        $show = $this->getJson('/api/v1/orders/'.$orderId);
        $show->assertOk();
        $shownProductIds = collect($show->json('data.lines'))->pluck('product_id')->all();
        $this->assertSame([$included->product_id], $shownProductIds);

        $invoice = $this->get('/api/v1/orders/'.$orderId.'/invoice');
        $invoice->assertOk();
        $invoice->assertSee($included->product->name, false);
        $invoice->assertDontSee($excluded->product->name, false);

        $leftover = Order::query()
            ->where('client_id', $client->id)
            ->where('kind', Order::KIND_CART)
            ->first();
        $this->assertNotNull($leftover);
        $this->assertTrue($leftover->lines()->where('product_id', $excluded->product_id)->exists());
        $this->assertFalse($leftover->lines()->where('product_id', $included->product_id)->exists());
    }

    public function test_checkout_rejects_cart_when_every_line_is_unchecked(): void
    {
        [$client, $cart] = $this->makeClientCartWithIncludedAndExcludedLines();
        $cart->lines()->update(['is_included' => false]);

        $this->actingAs($client, 'web');
        $response = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload());

        $response->assertStatus(422);
        $this->assertSame(Order::KIND_CART, $cart->fresh()->kind);
        $this->assertSame(2, $cart->lines()->count());
        $this->assertSame(0, $cart->payments()->count());
    }

    public function test_deferred_payment_success_moves_unchecked_lines_off_the_order(): void
    {
        [$client, $cart, $included, $excluded] = $this->makeClientCartWithIncludedAndExcludedLines();
        $cart->update([
            'shipping_price' => 9.00,
        ]);
        $payment = $cart->payments()->create([
            'amount' => $cart->amountDueForCheckoutPayment(),
            'payment_method' => Payment::METHOD_CARD,
            'status' => Payment::STATUS_PENDING,
            'currency' => 'EUR',
        ]);

        app(PaymentCompletionService::class)->markSucceeded($payment);

        $order = $cart->fresh();
        $this->assertSame(Order::KIND_ORDER, $order->kind);
        $this->assertEqualsCanonicalizing(
            [$included->product_id],
            $order->lines()->pluck('product_id')->all()
        );

        $leftover = Order::query()
            ->where('client_id', $client->id)
            ->where('kind', Order::KIND_CART)
            ->first();
        $this->assertNotNull($leftover);
        $this->assertTrue($leftover->lines()->where('product_id', $excluded->product_id)->exists());
    }

    public function test_session_cart_merge_keeps_unchecked_lines(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat_merge_'.uniqid(), 'Category');
        $product = $this->createProductForTests($category->id, 'm_'.uniqid(), 'Saved later', null, [
            'price' => 12.00,
            'stock' => 5,
        ]);

        $this->withSession([
            'cart_lines' => [
                'p-'.$product->id => [
                    'product_id' => $product->id,
                    'pack_id' => null,
                    'quantity' => 1,
                    'included' => false,
                ],
            ],
        ]);

        $this->actingAs($client, 'web');
        $this->postJson('/api/v1/cart/merge')->assertOk();

        $cart = Order::query()
            ->where('client_id', $client->id)
            ->where('kind', Order::KIND_CART)
            ->first();
        $this->assertNotNull($cart);
        $line = $cart->lines()->where('product_id', $product->id)->first();
        $this->assertNotNull($line);
        $this->assertFalse((bool) $line->is_included);
    }

    /**
     * @return array{0: Client, 1: Order, 2: OrderLine, 3: OrderLine}
     */
    private function makeClientCartWithIncludedAndExcludedLines(): array
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat_ex_'.uniqid(), 'Category');
        $includedProduct = $this->createProductForTests($category->id, 'in_'.uniqid(), 'Paid cylinder', null, [
            'price' => 25.00,
            'stock' => 10,
        ]);
        $excludedProduct = $this->createProductForTests($category->id, 'ex_'.uniqid(), 'Saved handle', null, [
            'price' => 40.00,
            'stock' => 10,
        ]);

        $cart = Order::query()->create([
            'client_id' => $client->id,
            'kind' => Order::KIND_CART,
            'status' => null,
            'installation_requested' => false,
        ]);

        $included = OrderLine::query()->create([
            'order_id' => $cart->id,
            'product_id' => $includedProduct->id,
            'quantity' => 1,
            'unit_price' => 25.00,
            'is_included' => true,
        ]);
        $excluded = OrderLine::query()->create([
            'order_id' => $cart->id,
            'product_id' => $excludedProduct->id,
            'quantity' => 1,
            'unit_price' => 40.00,
            'is_included' => false,
        ]);

        $included->setRelation('product', $includedProduct);
        $excluded->setRelation('product', $excludedProduct);

        return [$client, $cart, $included, $excluded];
    }

    private function makeClient(): Client
    {
        return Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'buyer_'.uniqid('', true).'@ietf.org',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(): array
    {
        return [
            'checkout_demo_skip_payment' => true,
            'shipping_street' => 'Carrer 1',
            'shipping_city' => 'Barcelona',
            'shipping_province' => '',
            'shipping_postal_code' => '08001',
            'shipping_note' => '',
            'installation_street' => '',
            'installation_city' => '',
            'installation_postal_code' => '',
            'installation_note' => '',
            'accept_terms_of_sale' => true,
        ];
    }
}
