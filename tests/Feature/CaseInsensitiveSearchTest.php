<?php

namespace Tests\Feature;

use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseInsensitiveSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_storefront_product_search_is_case_insensitive(): void
    {
        $category = $this->createProductCategoryForTests('ci-cat', 'CI cat');
        $product = $this->createProductForTests($category->id, 'CI-DOM-1', 'Producto Dom Especial');

        $upper = $this->getJson('/api/v1/products?include_packs=0&search=DOM');
        $upper->assertOk()->assertJsonPath('success', true);
        $upperIds = collect($upper->json('data'))->pluck('id')->all();
        $this->assertContains($product->id, $upperIds);

        $lower = $this->getJson('/api/v1/products?include_packs=0&search=dom');
        $lower->assertOk();
        $lowerIds = collect($lower->json('data'))->pluck('id')->all();
        $this->assertContains($product->id, $lowerIds);
    }

    public function test_admin_product_search_is_case_insensitive(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $category = $this->createProductCategoryForTests('ci-admin-cat', 'CI admin cat');
        $product = $this->createProductForTests($category->id, 'ABUS-CI-9', 'Cerradura Abus Demo');

        $response = $this->getJson('/api/v1/admin/products?search=abus');
        $response->assertOk()->assertJsonPath('success', true);
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($product->id, $ids);
    }
}
