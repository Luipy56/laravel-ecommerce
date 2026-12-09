<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Support\CatalogTranslationSync;
use App\Services\Search\ProductSearchService;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogSearchByLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_text_search_finds_ca_only_product_from_es_and_en_ui(): void
    {
        $category = $this->createProductCategoryForTests('loc-cat', 'Locale cat');
        $p = Product::create([
            'category_id' => $category->id,
            'code' => '1COPIFAMAGNET',
            'price' => 1,
            'stock' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncProductTranslations($p, [
            'ca' => ['name' => 'COPIA LLAVE IFAM MAGNETICA', 'description' => null],
        ]);

        $svc = new ProductSearchService;
        $query = 'COPIA LLAVE IFAM MAGNETICA';

        foreach (['ca', 'es', 'en'] as $locale) {
            $hits = $svc->search($query, $locale);
            $this->assertGreaterThanOrEqual(
                1,
                $hits->count(),
                "Expected ca-only product to be found when searching with locale {$locale}"
            );
            $this->assertTrue(
                $hits->contains(fn (Product $hit) => (int) $hit->id === (int) $p->id),
                "Expected product id {$p->id} in {$locale} search results"
            );
        }
    }

    public function test_preferred_locale_match_ranks_above_other_locale_match(): void
    {
        $category = $this->createProductCategoryForTests('loc-rank', 'Locale rank cat');

        $preferredHit = Product::create([
            'category_id' => $category->id,
            'code' => 'RANK-ES-ONLY',
            'price' => 1,
            'stock' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncProductTranslations($preferredHit, [
            'es' => ['name' => 'PalabraunicaRankDemo888', 'description' => null],
        ]);

        $fallbackHit = Product::create([
            'category_id' => $category->id,
            'code' => 'RANK-CA-ONLY',
            'price' => 1,
            'stock' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncProductTranslations($fallbackHit, [
            'ca' => ['name' => 'PalabraunicaRankDemo888', 'description' => null],
        ]);

        $svc = new ProductSearchService;
        $hits = $svc->search('PalabraunicaRankDemo888', 'es');

        $this->assertGreaterThanOrEqual(2, $hits->count());
        $this->assertSame(
            (int) $preferredHit->id,
            (int) $hits->first()->id,
            'Preferred-locale (es) match should rank above ca-only fallback match'
        );
    }

    public function test_admin_products_search_finds_ca_only_name_with_es_accept_language(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();

        $category = $this->createProductCategoryForTests('loc-admin-cat', 'Locale admin cat');
        $p = Product::create([
            'category_id' => $category->id,
            'code' => '1COPIFAMAGNET-ADM',
            'price' => 1,
            'stock' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncProductTranslations($p, [
            'ca' => ['name' => 'COPIA LLAVE IFAM MAGNETICA', 'description' => null],
        ]);

        $response = $this->getJson(
            '/api/v1/admin/products?search='.rawurlencode('COPIA LLAVE IFAM MAGNETICA'),
            ['Accept-Language' => 'es']
        );
        $response->assertOk()->assertJsonPath('success', true);
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($p->id, $ids);
    }

    public function test_storefront_catalog_search_api_finds_ca_only_with_es_locale(): void
    {
        $category = $this->createProductCategoryForTests('loc-api-cat', 'Locale api cat');
        $p = Product::create([
            'category_id' => $category->id,
            'code' => '1COPIFAMAGNET-API',
            'price' => 1,
            'stock' => 1,
            'is_active' => true,
        ]);
        CatalogTranslationSync::syncProductTranslations($p, [
            'ca' => ['name' => 'COPIA LLAVE IFAM MAGNETICA', 'description' => null],
        ]);

        $response = $this->getJson(
            '/api/v1/products/search?q='.rawurlencode('COPIA LLAVE IFAM MAGNETICA'),
            ['Accept-Language' => 'es']
        );
        $response->assertOk()->assertJsonPath('success', true);
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($p->id, $ids);
    }
}
