<?php

namespace Tests\Feature;

use App\Models\Pack;
use App\Models\PackImage;
use App\Models\ProductImage;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductImageReorderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function loginAsAdmin(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();
    }

    public function test_guest_cannot_reorder_product_images(): void
    {
        $category = $this->createProductCategoryForTests('img-guest', 'Guest cat');
        $product = $this->createProductForTests($category->id, 'IMG-GUEST', 'Guest product');

        $this->putJson('/api/v1/admin/products/'.$product->id.'/images/reorder', [
            'image_ids' => [1, 2],
        ])->assertUnauthorized();
    }

    public function test_admin_can_reorder_product_images(): void
    {
        $this->loginAsAdmin();

        $category = $this->createProductCategoryForTests('img-reorder', 'Reorder cat');
        $product = $this->createProductForTests($category->id, 'IMG-REORDER', 'Reorder product');

        $first = ProductImage::create([
            'product_id' => $product->id,
            'storage_path' => 'products/'.$product->id.'/a.jpg',
            'filename' => 'a.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $second = ProductImage::create([
            'product_id' => $product->id,
            'storage_path' => 'products/'.$product->id.'/b.jpg',
            'filename' => 'b.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $third = ProductImage::create([
            'product_id' => $product->id,
            'storage_path' => 'products/'.$product->id.'/c.jpg',
            'filename' => 'c.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $response = $this->putJson('/api/v1/admin/products/'.$product->id.'/images/reorder', [
            'image_ids' => [$third->id, $first->id, $second->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.images.0.id', $third->id)
            ->assertJsonPath('data.images.1.id', $first->id)
            ->assertJsonPath('data.images.2.id', $second->id);

        $this->assertDatabaseHas('product_images', ['id' => $third->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('product_images', ['id' => $first->id, 'sort_order' => 2]);
        $this->assertDatabaseHas('product_images', ['id' => $second->id, 'sort_order' => 3]);
    }

    public function test_reorder_rejects_foreign_or_incomplete_image_ids(): void
    {
        $this->loginAsAdmin();

        $category = $this->createProductCategoryForTests('img-own', 'Own cat');
        $product = $this->createProductForTests($category->id, 'IMG-OWN', 'Own product');
        $other = $this->createProductForTests($category->id, 'IMG-OTHER', 'Other product');

        $mine = ProductImage::create([
            'product_id' => $product->id,
            'storage_path' => 'products/'.$product->id.'/a.jpg',
            'filename' => 'a.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $foreign = ProductImage::create([
            'product_id' => $other->id,
            'storage_path' => 'products/'.$other->id.'/x.jpg',
            'filename' => 'x.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->putJson('/api/v1/admin/products/'.$product->id.'/images/reorder', [
            'image_ids' => [$foreign->id],
        ])->assertStatus(422);

        $this->putJson('/api/v1/admin/products/'.$product->id.'/images/reorder', [
            'image_ids' => [$mine->id, $foreign->id],
        ])->assertStatus(422);

        $this->assertDatabaseHas('product_images', ['id' => $mine->id, 'sort_order' => 1]);
    }

    public function test_admin_can_reorder_pack_images(): void
    {
        $this->loginAsAdmin();

        $pack = Pack::create([
            'price' => 10,
            'discount_percent' => null,
            'is_trending' => false,
            'is_active' => true,
            'contains_keys' => false,
        ]);

        $first = PackImage::create([
            'pack_id' => $pack->id,
            'storage_path' => 'packs/'.$pack->id.'/a.jpg',
            'filename' => 'a.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $second = PackImage::create([
            'pack_id' => $pack->id,
            'storage_path' => 'packs/'.$pack->id.'/b.jpg',
            'filename' => 'b.jpg',
            'size_bytes' => 10,
            'checksum' => null,
            'content_type' => 'image/jpeg',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $response = $this->putJson('/api/v1/admin/packs/'.$pack->id.'/images/reorder', [
            'image_ids' => [$second->id, $first->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.images.0.id', $second->id)
            ->assertJsonPath('data.images.1.id', $first->id);

        $this->assertDatabaseHas('pack_images', ['id' => $second->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('pack_images', ['id' => $first->id, 'sort_order' => 2]);
    }
}
