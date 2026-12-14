<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Feature;
use App\Models\FeatureName;
use App\Models\Product;
use App\Services\BrandFromFeatureRemapper;
use App\Support\CatalogTranslationSync;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBrandAndProductBrandModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function loginAdmin(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();
    }

    public function test_admin_brand_crud_and_list(): void
    {
        $this->loginAdmin();

        $create = $this->postJson('/api/v1/admin/brands', [
            'code' => 'abus',
            'name' => 'Abus',
            'is_active' => true,
            'translations' => [
                'es' => ['name' => 'Abus'],
                'en' => ['name' => 'Abus'],
            ],
        ]);
        $create->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'abus')
            ->assertJsonPath('data.name', 'Abus');

        $id = $create->json('data.id');

        $this->getJson('/api/v1/admin/brands')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['id' => $id, 'code' => 'abus']);

        $this->getJson("/api/v1/admin/brands/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->putJson("/api/v1/admin/brands/{$id}", [
            'code' => 'abus',
            'name' => 'ABUS',
            'is_active' => true,
            'translations' => [
                'es' => ['name' => 'ABUS'],
                'en' => ['name' => 'ABUS'],
            ],
        ])->assertOk()->assertJsonPath('data.name', 'ABUS');

        $this->deleteJson("/api/v1/admin/brands/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('brands', ['id' => $id, 'is_active' => false]);
    }

    public function test_admin_product_accepts_brand_id_and_model(): void
    {
        $this->loginAdmin();
        $category = $this->createProductCategoryForTests('cat-brand', 'Brand cat');
        $brand = Brand::create(['code' => 'keso', 'is_active' => true]);
        CatalogTranslationSync::syncBrandTranslations($brand, [
            'ca' => ['name' => 'Keso'],
            'es' => ['name' => 'Keso'],
            'en' => ['name' => 'Keso'],
        ]);

        $response = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'O2',
            'code' => 'BRAND-MDL-1',
            'name' => 'Product with brand',
            'description' => null,
            'price' => 99,
            'stock' => 2,
            'is_active' => true,
            'is_featured' => false,
            'is_double_clutch' => false,
            'has_card' => false,
            'contains_keys' => false,
            'is_extra_keys_available' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.brand_id', $brand->id)
            ->assertJsonPath('data.model', 'O2')
            ->assertJsonPath('data.brand.name', 'Keso');

        $productId = $response->json('data.id');

        $this->getJson("/api/v1/products/{$productId}")
            ->assertOk()
            ->assertJsonPath('data.brand.name', 'Keso')
            ->assertJsonPath('data.model', 'O2')
            ->assertJsonPath('data.code', 'BRAND-MDL-1');
    }

    public function test_remap_from_feature_brand_is_idempotent(): void
    {
        $category = $this->createProductCategoryForTests('cat-remap', 'Remap cat');
        $product = $this->createProductForTests($category->id, 'REMAP-1', 'Remap product');

        $featureName = FeatureName::create(['code' => 'brand', 'is_active' => true]);
        CatalogTranslationSync::syncFeatureNameTranslations($featureName, [
            'ca' => ['name' => 'Marca'],
            'es' => ['name' => 'Marca'],
            'en' => ['name' => 'Brand'],
        ]);

        $feature = Feature::create(['feature_name_id' => $featureName->id, 'is_active' => true]);
        CatalogTranslationSync::syncFeatureTranslations($feature, [
            'ca' => ['value' => 'Securemme'],
            'es' => ['value' => 'Securemme'],
            'en' => ['value' => 'Securemme'],
        ]);
        $product->features()->sync([$feature->id]);

        $remapper = app(BrandFromFeatureRemapper::class);
        $first = $remapper->remap();
        $this->assertSame(1, $first['brands_created']);
        $this->assertSame(1, $first['products_updated']);

        $product->refresh();
        $this->assertNotNull($product->brand_id);
        $brandCount = Brand::query()->count();

        $second = $remapper->remap();
        $this->assertSame(0, $second['brands_created']);
        $this->assertSame(0, $second['products_updated']);
        $this->assertSame($brandCount, Brand::query()->count());
        $this->assertSame(1, FeatureName::query()->where('code', 'brand')->count());
        $this->assertDatabaseHas('product_features', [
            'product_id' => $product->id,
            'feature_id' => $feature->id,
        ]);
    }
}
