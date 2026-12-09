<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Decouple key-color eligibility (contains_keys) from extra/duplicate keys pricing.
     * Backfill: products that already offered extra keys keep color UI until admins refine.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('contains_keys')
                ->default(false)
                ->after('competitor_url')
                ->comment('Product has keys; enables key color options on storefront');
        });

        DB::table('products')
            ->where('is_extra_keys_available', true)
            ->update(['contains_keys' => true]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('contains_keys');
        });
    }
};
