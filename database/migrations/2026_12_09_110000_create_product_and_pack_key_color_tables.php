<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-product / per-pack assignment of catalog key colors (additive pivots).
     * Backfill: products/packs with contains_keys get all currently active colors so
     * storefront behaviour stays until admins refine assignments.
     */
    public function up(): void
    {
        Schema::create('product_key_color', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('key_color_id')->constrained('key_colors')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['product_id', 'key_color_id']);
        });

        Schema::create('pack_key_color', function (Blueprint $table) {
            $table->foreignId('pack_id')->constrained('packs')->cascadeOnDelete();
            $table->foreignId('key_color_id')->constrained('key_colors')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['pack_id', 'key_color_id']);
        });

        $activeColorIds = DB::table('key_colors')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($activeColorIds === []) {
            return;
        }

        $nowRows = [];
        $sort = 0;
        foreach ($activeColorIds as $colorId) {
            $nowRows[] = ['key_color_id' => $colorId, 'sort_order' => $sort++];
        }

        $productIds = DB::table('products')->where('contains_keys', true)->pluck('id');
        foreach ($productIds as $productId) {
            foreach ($nowRows as $row) {
                DB::table('product_key_color')->insert([
                    'product_id' => $productId,
                    'key_color_id' => $row['key_color_id'],
                    'sort_order' => $row['sort_order'],
                ]);
            }
        }

        $packIds = DB::table('packs')->where('contains_keys', true)->pluck('id');
        foreach ($packIds as $packId) {
            foreach ($nowRows as $row) {
                DB::table('pack_key_color')->insert([
                    'pack_id' => $packId,
                    'key_color_id' => $row['key_color_id'],
                    'sort_order' => $row['sort_order'],
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pack_key_color');
        Schema::dropIfExists('product_key_color');
    }
};
