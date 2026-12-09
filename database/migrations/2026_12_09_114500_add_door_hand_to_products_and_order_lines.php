<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('requires_door_hand')->default(false)->after('extra_key_unit_price');
            $table->string('door_hand_admin_label', 100)->nullable()->after('requires_door_hand');
        });

        Schema::table('order_lines', function (Blueprint $table) {
            $table->string('door_hand', 16)->nullable()->after('key_color_name');
            $table->json('pack_door_hands')->nullable()->after('door_hand');
        });
    }

    public function down(): void
    {
        Schema::table('order_lines', function (Blueprint $table) {
            $table->dropColumn(['door_hand', 'pack_door_hands']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['requires_door_hand', 'door_hand_admin_label']);
        });
    }
};
