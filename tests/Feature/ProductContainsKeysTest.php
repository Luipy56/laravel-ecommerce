<?php

namespace Tests\Feature;

use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductContainsKeysTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_admin_can_store_contains_keys_independently_of_extra_keys(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $category = $this->createProductCategoryForTests('cat-ck', 'Contains keys cat');

        $response = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'code' => 'CK-ONLY-1',
            'name' => 'Product with keys no extras',
            'description' => null,
            'price' => 50,
            'stock' => 3,
            'contains_keys' => true,
            'is_extra_keys_available' => false,
            'extra_key_unit_price' => null,
            'is_active' => true,
            'is_featured' => false,
            'is_double_clutch' => false,
            'has_card' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.contains_keys', true)
            ->assertJsonPath('data.is_extra_keys_available', false);

        $this->assertDatabaseHas('products', [
            'code' => 'CK-ONLY-1',
            'contains_keys' => true,
            'is_extra_keys_available' => false,
        ]);
    }

    public function test_public_product_resource_exposes_contains_keys(): void
    {
        $category = $this->createProductCategoryForTests('cat-pub-ck', 'Public CK');
        $product = $this->createProductForTests($category->id, 'PUB-CK-1', 'Public lock', null, [
            'contains_keys' => true,
            'is_extra_keys_available' => false,
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.contains_keys', true)
            ->assertJsonPath('data.is_extra_keys_available', false);
    }

    public function test_admin_can_enable_extra_keys_without_contains_keys(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $category = $this->createProductCategoryForTests('cat-warn', 'Warn cat');

        // Soft warning is UI-only; API still accepts the combination.
        $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'code' => 'EXTRA-NO-CK',
            'name' => 'Extra without contains',
            'description' => null,
            'price' => 40,
            'stock' => 1,
            'contains_keys' => false,
            'is_extra_keys_available' => true,
            'extra_key_unit_price' => 12.5,
            'is_active' => true,
            'is_featured' => false,
            'is_double_clutch' => false,
            'has_card' => false,
        ])
            ->assertCreated()
            ->assertJsonPath('data.contains_keys', false)
            ->assertJsonPath('data.is_extra_keys_available', true)
            ->assertJsonPath('data.extra_key_unit_price', 12.5);
    }
}
