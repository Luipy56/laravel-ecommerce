<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\Pack;
use App\Models\PackItem;
use App\Support\CatalogTranslationSync;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoorHandCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function makeClient(): Client
    {
        return Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'doorhand_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_cart_requires_door_hand_when_product_flagged(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat-dh', 'Door hands');
        $product = $this->createProductForTests($category->id, 'DH-1', 'Maneta', null, [
            'requires_door_hand' => true,
        ]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertStatus(422)->assertJsonPath('code', 'door_hand_required');

        $ok = $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 5,
            'door_hand' => 'left',
        ]);
        $ok->assertOk()
            ->assertJsonPath('data.lines.0.door_hand', 'left')
            ->assertJsonPath('data.lines.0.quantity', 1);

        $cart = Order::query()->where('client_id', $client->id)->where('kind', Order::KIND_CART)->first();
        $this->assertSame(1, $cart->lines()->count());
        $this->assertSame('left', $cart->lines()->first()->door_hand);
        $this->assertSame(1, (int) $cart->lines()->first()->quantity);
    }

    public function test_same_hand_twice_creates_two_lines(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat-dh2', 'Door hands');
        $product = $this->createProductForTests($category->id, 'DH-2', 'Maneta 2', null, [
            'requires_door_hand' => true,
        ]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'door_hand' => 'right',
        ])->assertOk();

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'door_hand' => 'right',
        ])->assertOk()->assertJsonCount(2, 'data.lines');

        $cart = Order::query()->where('client_id', $client->id)->where('kind', Order::KIND_CART)->first();
        $this->assertSame(2, $cart->lines()->count());
    }

    public function test_cart_rejects_invalid_door_hand_on_non_flagged_product(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat-plain', 'Plain');
        $product = $this->createProductForTests($category->id, 'PLAIN-1', 'Plain product');

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'door_hand' => 'left',
        ])->assertStatus(422);
    }

    public function test_pack_requires_component_door_hands(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat-pack-dh', 'Pack DH');
        $withHand = $this->createProductForTests($category->id, 'DH-PACK-A', 'Handle A', null, [
            'requires_door_hand' => true,
        ]);
        $plain = $this->createProductForTests($category->id, 'DH-PACK-B', 'Plain B');

        $pack = Pack::query()->create([
            'price' => 50,
            'is_active' => true,
            'contains_keys' => false,
        ]);
        CatalogTranslationSync::syncPackTranslations($pack, [
            'ca' => ['name' => 'Pack DH', 'description' => null],
            'es' => ['name' => 'Pack DH', 'description' => null],
            'en' => ['name' => 'Pack DH', 'description' => null],
        ]);
        PackItem::query()->create(['pack_id' => $pack->id, 'product_id' => $withHand->id, 'is_active' => true]);
        PackItem::query()->create(['pack_id' => $pack->id, 'product_id' => $plain->id, 'is_active' => true]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'pack_id' => $pack->id,
            'quantity' => 1,
        ])->assertStatus(422);

        $ok = $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'pack_id' => $pack->id,
            'quantity' => 3,
            'pack_door_hands' => [
                ['product_id' => $withHand->id, 'door_hand' => 'left'],
            ],
        ]);
        $ok->assertOk()
            ->assertJsonPath('data.lines.0.quantity', 1)
            ->assertJsonPath('data.lines.0.pack_door_hands.'.$withHand->id, 'left');
    }

    public function test_checkout_blocked_when_door_hand_missing(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat-dh-co', 'Door checkout');
        $product = $this->createProductForTests($category->id, 'DH-CO', 'Handle CO', null, [
            'requires_door_hand' => true,
        ]);

        $cart = Order::query()->create([
            'client_id' => $client->id,
            'kind' => Order::KIND_CART,
            'status' => null,
        ]);
        $cart->lines()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 10,
            'door_hand' => null,
        ]);

        $this->actingAs($client, 'web')->postJson('/api/v1/orders/checkout', [
            'accept_terms_of_sale' => true,
            'payment_method' => 'card',
            'shipping_street' => 'Carrer Test 1',
            'shipping_city' => 'Barcelona',
            'shipping_postal_code' => '08001',
            'checkout_demo_skip_payment' => true,
        ])->assertStatus(422)->assertJsonPath('code', 'door_hand_required');
    }

    public function test_admin_can_enable_requires_door_hand(): void
    {
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $category = $this->createProductCategoryForTests('cat-admin-dh', 'Admin DH');
        $product = $this->createProductForTests($category->id, 'DH-ADMIN', 'Admin handle');

        $this->putJson('/api/v1/admin/products/'.$product->id, [
            'category_id' => $category->id,
            'code' => $product->code,
            'name' => 'Admin handle',
            'price' => 12,
            'stock' => 5,
            'requires_door_hand' => true,
            'door_hand_admin_label' => 'INT-LEFT-RIGHT',
            'contains_keys' => false,
            'is_extra_keys_available' => false,
            'is_double_clutch' => false,
            'has_card' => false,
            'is_featured' => false,
            'is_active' => true,
            'feature_ids' => [],
            'key_color_ids' => [],
        ])->assertOk()
            ->assertJsonPath('data.requires_door_hand', true)
            ->assertJsonPath('data.door_hand_admin_label', 'INT-LEFT-RIGHT');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'requires_door_hand' => true,
            'door_hand_admin_label' => 'INT-LEFT-RIGHT',
        ]);
    }

    public function test_product_show_exposes_requires_door_hand(): void
    {
        $category = $this->createProductCategoryForTests('cat-show-dh', 'Show DH');
        $product = $this->createProductForTests($category->id, 'DH-SHOW', 'Show handle', null, [
            'requires_door_hand' => true,
        ]);

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.requires_door_hand', true);
    }

    public function test_invoice_html_includes_door_hand_label(): void
    {
        $client = $this->makeClient();
        $category = $this->createProductCategoryForTests('cat-inv-dh', 'Invoice DH');
        $product = $this->createProductForTests($category->id, 'DH-INV', 'Invoice handle', null, [
            'requires_door_hand' => true,
        ]);

        $order = Order::query()->create([
            'client_id' => $client->id,
            'kind' => Order::KIND_ORDER,
            'status' => Order::STATUS_PENDING,
            'order_date' => now(),
            'shipping_price' => 9,
        ]);
        $order->lines()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 20,
            'door_hand' => 'right',
        ]);
        $order->load(['lines.product', 'lines.pack.items.product', 'addresses', 'client.contacts', 'client.addresses', 'payments']);

        $html = view('pdf.invoice', ['order' => $order])->render();
        $this->assertStringContainsString(__('shop.door_hand.label'), $html);
        $this->assertStringContainsString(__('shop.door_hand.right'), $html);
    }
}
