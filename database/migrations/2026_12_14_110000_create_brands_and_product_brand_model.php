<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * First-class brands (+ translations) and product brand_id / model columns.
     * Data remap from feature `brand` is via `brands:remap-from-features` (idempotent).
     */
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->nullable()->unique()->comment('Brand code / slug');
            $table->boolean('is_active')->default(true)->comment('Disable without deleting');
            $table->timestamps();
        });

        Schema::create('brand_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name', 255)->nullable();
            $table->timestamps();
            $table->unique(['brand_id', 'locale']);
        });
        $this->addLocaleCheck('brand_translations');

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->after('category_id')->constrained('brands')->nullOnDelete();
            $table->string('model', 255)->nullable()->after('brand_id')->comment('Free-text product model');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
            $table->dropColumn('model');
        });
        Schema::dropIfExists('brand_translations');
        Schema::dropIfExists('brands');
    }

    private function addLocaleCheck(string $table): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_locale_check CHECK (locale in ('ca','es','en'))");
        }
        if ($driver === 'sqlite') {
            DB::statement("CREATE TRIGGER {$table}_locale_insert BEFORE INSERT ON {$table} FOR EACH ROW WHEN NEW.locale NOT IN ('ca','es','en') BEGIN SELECT RAISE(ABORT, 'invalid locale'); END");
            DB::statement("CREATE TRIGGER {$table}_locale_update BEFORE UPDATE ON {$table} FOR EACH ROW WHEN NEW.locale NOT IN ('ca','es','en') BEGIN SELECT RAISE(ABORT, 'invalid locale'); END");
        }
    }
};
