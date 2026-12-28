<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Quantity of keys included with the product when contains_keys is true.
     * Existing contains_keys=true rows keep null until an admin fills the count.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('included_keys_count')
                ->nullable()
                ->after('contains_keys')
                ->comment('Keys included with product when contains_keys; null when unchecked or not yet set');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('included_keys_count');
        });
    }
};
