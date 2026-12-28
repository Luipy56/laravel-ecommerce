<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\KeyColor;
use App\Models\Order;
use App\Models\Pack;
use App\Support\CatalogTranslationSync;
use App\Support\KeyColorSnapshot;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeyColorCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_public_key_colors_lists_active_colors(): void
    {
        $color = KeyColor::query()->create([
            'rgb_code' => '#FFD700',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($color, [
            'ca' => ['name' => 'Or'],
            'es' => ['name' => 'Oro'],
            'en' => ['name' => 'Gold'],
        ]);

        KeyColor::query()->create([
            'rgb_code' => '#000000',
            'sort_order' => 99,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/key-colors');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.rgb_code', '#FFD700')
            ->assertJsonPath('data.0.name', 'Gold');
    }

    public function test_cart_line_stores_key_color_for_product_with_keys(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'keycolor_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat-keys', 'Keys');
        $product = $this->createProductForTests($category->id, 'KEY-PROD-1', 'Lock with keys', null, [
            'contains_keys' => true,
            'is_extra_keys_available' => true,
            'extra_key_unit_price' => 15.00,
        ]);

        $color = KeyColor::query()->create([
            'rgb_code' => '#C0C0C0',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($color, [
            'ca' => ['name' => 'Plata'],
            'es' => ['name' => 'Plata'],
            'en' => ['name' => 'Silver'],
        ]);
        $product->keyColors()->sync([$color->id => ['sort_order' => 0]]);

        $response = $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'key_color_id' => $color->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.lines.0.key_color_id', $color->id);

        $cart = Order::query()->where('client_id', $client->id)->where('kind', Order::KIND_CART)->first();
        $this->assertNotNull($cart);
        $line = $cart->lines()->first();
        $this->assertSame($color->id, $line->key_color_id);
    }

    public function test_cart_line_stores_extra_keys_qty_when_adding_product(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'extrakeys_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat-extra', 'Extra keys');
        $product = $this->createProductForTests($category->id, 'KEY-PROD-3', 'Lock with duplicates', null, [
            'is_extra_keys_available' => true,
            'extra_key_unit_price' => 26.00,
        ]);

        $response = $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'extra_keys_qty' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.lines.0.extra_keys_qty', 2);

        $cart = Order::query()->where('client_id', $client->id)->where('kind', Order::KIND_CART)->first();
        $line = $cart->lines()->first();
        $this->assertSame(2, $line->extra_keys_qty);
        $this->assertSame(26.00, (float) $line->extra_key_unit_price);
    }

    public function test_checkout_snapshots_key_color_on_order_line(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'snap_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat-keys-2', 'Keys 2');
        $product = $this->createProductForTests($category->id, 'KEY-PROD-2', 'Lock', null, [
            'contains_keys' => true,
            'is_extra_keys_available' => true,
        ]);

        $color = KeyColor::query()->create([
            'rgb_code' => '#CD7F32',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($color, [
            'ca' => ['name' => 'Bronze'],
            'es' => ['name' => 'Bronce'],
            'en' => ['name' => 'Bronze'],
        ]);

        $cart = Order::query()->create([
            'client_id' => $client->id,
            'kind' => Order::KIND_CART,
            'status' => null,
        ]);
        $cart->lines()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $product->effectivePrice(),
            'key_color_id' => $color->id,
        ]);

        KeyColorSnapshot::freezeOnOrderLines($cart->fresh(['lines.keyColor.translations']));

        $line = $cart->lines()->first()->fresh();
        $this->assertSame('#CD7F32', $line->key_color_rgb);
        $this->assertSame('Bronze', $line->key_color_name);
    }

    public function test_cart_rejects_key_color_when_product_lacks_contains_keys(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'nokeys_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat-no-keys', 'No keys');
        $product = $this->createProductForTests($category->id, 'KEY-PROD-NO', 'Lock without keys flag', null, [
            'contains_keys' => false,
            'is_extra_keys_available' => true,
            'extra_key_unit_price' => 10.00,
        ]);

        $color = KeyColor::query()->create([
            'rgb_code' => '#AABBCC',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($color, [
            'ca' => ['name' => 'Blau'],
            'es' => ['name' => 'Azul'],
            'en' => ['name' => 'Blue'],
        ]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'key_color_id' => $color->id,
        ])->assertStatus(422);
    }

    public function test_cart_accepts_key_color_when_contains_keys_without_extra_keys(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'coloronly_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat-color-only', 'Color only');
        $product = $this->createProductForTests($category->id, 'KEY-PROD-COLOR', 'Lock with color only', null, [
            'contains_keys' => true,
            'is_extra_keys_available' => false,
        ]);

        $color = KeyColor::query()->create([
            'rgb_code' => '#112233',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($color, [
            'ca' => ['name' => 'Negre'],
            'es' => ['name' => 'Negro'],
            'en' => ['name' => 'Black'],
        ]);
        $product->keyColors()->sync([$color->id => ['sort_order' => 0]]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'key_color_id' => $color->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.lines.0.key_color_id', $color->id)
            ->assertJsonPath('data.lines.0.product.contains_keys', true)
            ->assertJsonPath('data.lines.0.product.is_extra_keys_available', false);
    }

    public function test_cart_rejects_key_color_not_assigned_to_product(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'unassigned_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = $this->createProductCategoryForTests('cat-assign', 'Assign colors');
        $product = $this->createProductForTests($category->id, 'KEY-PROD-ASSIGN', 'Lock subset colors', null, [
            'contains_keys' => true,
        ]);

        $assigned = KeyColor::query()->create([
            'rgb_code' => '#111111',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($assigned, [
            'ca' => ['name' => 'Assignat'],
            'es' => ['name' => 'Asignado'],
            'en' => ['name' => 'Assigned'],
        ]);
        $other = KeyColor::query()->create([
            'rgb_code' => '#222222',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($other, [
            'ca' => ['name' => 'Altres'],
            'es' => ['name' => 'Otro'],
            'en' => ['name' => 'Other'],
        ]);
        $product->keyColors()->sync([$assigned->id => ['sort_order' => 0]]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'product_id' => $product->id,
            'quantity' => 1,
            'key_color_id' => $other->id,
        ])->assertStatus(422);
    }

    public function test_product_show_returns_only_assigned_active_key_colors(): void
    {
        $category = $this->createProductCategoryForTests('cat-show-colors', 'Show colors');
        $product = $this->createProductForTests($category->id, 'KEY-SHOW-COLORS', 'Lock show colors', null, [
            'contains_keys' => true,
            'is_active' => true,
        ]);

        $activeAssigned = KeyColor::query()->create([
            'rgb_code' => '#AABB11',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($activeAssigned, [
            'ca' => ['name' => 'Verd'],
            'es' => ['name' => 'Verde'],
            'en' => ['name' => 'Green'],
        ]);
        $inactiveAssigned = KeyColor::query()->create([
            'rgb_code' => '#AABB22',
            'sort_order' => 2,
            'is_active' => false,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($inactiveAssigned, [
            'ca' => ['name' => 'Inactiu'],
            'es' => ['name' => 'Inactivo'],
            'en' => ['name' => 'Inactive'],
        ]);
        $unassigned = KeyColor::query()->create([
            'rgb_code' => '#AABB33',
            'sort_order' => 3,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($unassigned, [
            'ca' => ['name' => 'Fora'],
            'es' => ['name' => 'Fuera'],
            'en' => ['name' => 'Out'],
        ]);
        $product->keyColors()->sync([
            $activeAssigned->id => ['sort_order' => 0],
            $inactiveAssigned->id => ['sort_order' => 1],
        ]);

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.key_colors')
            ->assertJsonPath('data.key_colors.0.id', $activeAssigned->id)
            ->assertJsonPath('data.key_colors.0.rgb_code', '#AABB11');
    }

    public function test_admin_can_assign_key_colors_on_product_update(): void
    {
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $category = $this->createProductCategoryForTests('cat-admin-assign', 'Admin assign');
        $product = $this->createProductForTests($category->id, 'KEY-ADMIN-ASSIGN', 'Admin assign product', null, [
            'contains_keys' => true,
            'price' => 20,
            'stock' => 5,
        ]);
        $color = KeyColor::query()->create([
            'rgb_code' => '#334455',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($color, [
            'ca' => ['name' => 'Blau fosc'],
            'es' => ['name' => 'Azul oscuro'],
            'en' => ['name' => 'Dark blue'],
        ]);

        $this->putJson('/api/v1/admin/products/'.$product->id, [
            'category_id' => $category->id,
            'code' => $product->code,
            'name' => $product->name,
            'price' => 20,
            'stock' => 5,
            'contains_keys' => true,
            'included_keys_count' => 1,
            'is_extra_keys_available' => false,
            'is_active' => true,
            'is_featured' => false,
            'is_double_clutch' => false,
            'has_card' => false,
            'feature_ids' => [],
            'key_color_ids' => [$color->id],
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.key_colors.0.id', $color->id);

        $this->assertDatabaseHas('product_key_color', [
            'product_id' => $product->id,
            'key_color_id' => $color->id,
        ]);
    }

    public function test_cart_rejects_key_color_not_assigned_to_pack(): void
    {
        $client = Client::query()->create([
            'type' => 'person',
            'identification' => null,
            'login_email' => 'pack_unassigned_'.uniqid('', true).'@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $pack = Pack::query()->create([
            'price' => 40,
            'is_active' => true,
            'contains_keys' => true,
        ]);
        CatalogTranslationSync::syncPackTranslations($pack, [
            'ca' => ['name' => 'Pack claus', 'description' => null],
            'es' => ['name' => 'Pack llaves', 'description' => null],
            'en' => ['name' => 'Keys pack', 'description' => null],
        ]);

        $assigned = KeyColor::query()->create([
            'rgb_code' => '#556677',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($assigned, [
            'ca' => ['name' => 'Pack color'],
            'es' => ['name' => 'Color pack'],
            'en' => ['name' => 'Pack color'],
        ]);
        $other = KeyColor::query()->create([
            'rgb_code' => '#778899',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncKeyColorTranslations($other, [
            'ca' => ['name' => 'No pack'],
            'es' => ['name' => 'Sin pack'],
            'en' => ['name' => 'Not on pack'],
        ]);
        $pack->keyColors()->sync([$assigned->id => ['sort_order' => 0]]);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'pack_id' => $pack->id,
            'quantity' => 1,
            'key_color_id' => $other->id,
        ])->assertStatus(422);

        $this->actingAs($client, 'web')->postJson('/api/v1/cart/lines', [
            'pack_id' => $pack->id,
            'quantity' => 1,
            'key_color_id' => $assigned->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.lines.0.key_color_id', $assigned->id)
            ->assertJsonPath('data.lines.0.pack.key_colors.0.id', $assigned->id);
    }

    public function test_admin_can_create_key_color(): void
    {
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $response = $this->postJson('/api/v1/admin/key-colors', [
            'rgb_code' => '#1A1A1A',
            'sort_order' => 5,
            'is_active' => true,
            'name' => 'Negre',
            'translations' => [
                'es' => ['name' => 'Negro'],
                'en' => ['name' => 'Black'],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rgb_code', '#1A1A1A')
            ->assertJsonPath('data.name', 'Black');

        $this->assertDatabaseHas('key_colors', ['rgb_code' => '#1A1A1A']);
        $this->assertDatabaseHas('key_color_translations', [
            'locale' => 'en',
            'name' => 'Black',
        ]);
    }
}
