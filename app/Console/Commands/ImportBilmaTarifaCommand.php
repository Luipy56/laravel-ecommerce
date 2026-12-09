<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\CatalogTranslationSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Bulk-import Bilma (and related) tarifa rows from a pre-mapped CSV.
 *
 * Default mode is dry-run. Writes only with --execute.
 * Does not invent IVA policy: CSV "price" is already PVP with VAT.
 */
class ImportBilmaTarifaCommand extends Command
{
    /** @var array<string, array{ca: string, es?: string, en?: string}> */
    private const CATEGORY_LABELS = [
        'accesorios' => ['ca' => 'Accessoris', 'es' => 'Accesorios', 'en' => 'Accessories'],
        'kits' => ['ca' => 'Kits', 'es' => 'Kits', 'en' => 'Kits'],
        'bases' => ['ca' => 'Bases', 'es' => 'Bases', 'en' => 'Bases'],
        'cabezales' => ['ca' => 'Capçals', 'es' => 'Cabezales', 'en' => 'Lock heads'],
        'cierres' => ['ca' => 'Tancaments', 'es' => 'Cierres', 'en' => 'Lock sets'],
        'llaves' => ['ca' => 'Claus', 'es' => 'Llaves', 'en' => 'Keys'],
        'copias-llaves' => ['ca' => 'Còpies de claus', 'es' => 'Copias de llaves', 'en' => 'Key copies'],
        'servicios' => ['ca' => 'Serveis', 'es' => 'Servicios', 'en' => 'Services'],
        'cilindros' => ['ca' => 'Cilindres', 'es' => 'Cilindros', 'en' => 'Cylinders'],
        'escudo' => ['ca' => 'Escut', 'es' => 'Escudo', 'en' => 'Shield'],
        'segundo-cerrojo' => ['ca' => 'Segon pestell', 'es' => 'Segundo cerrojo', 'en' => 'Secondary lock'],
    ];

    protected $signature = 'products:import-bilma-tarifa
                            {--csv=tools/imports/bilma-tarifa-2026/mapped-products.csv : Path to mapped CSV}
                            {--locale=ca : Single translation locale to write}
                            {--brand= : Optional brand filter (BILMA|TOY|CASAS)}
                            {--limit=0 : Max rows to process (0 = all)}
                            {--execute : Persist changes (without this flag: dry-run only)}';

    protected $description = 'Import Bilma tarifa mapped CSV into the catalog (dry-run by default)';

    /** @var array<string, int> */
    private array $categoryCache = [];

    private int $wouldAdd = 0;

    private int $added = 0;

    private int $skipped = 0;

    private int $categoriesCreated = 0;

    /** @var list<string> */
    private array $skipReasons = [];

    /** @var array<string, int> */
    private array $categoryCounts = [];

    /** @var array<string, true> */
    private array $newCategoryCodes = [];

    public function handle(): int
    {
        $csvRel = (string) $this->option('csv');
        $csv = $this->resolvePath($csvRel);
        if ($csv === null || ! is_readable($csv)) {
            $this->error("CSV not readable: {$csvRel}");

            return self::FAILURE;
        }

        $locale = strtolower(trim((string) $this->option('locale')));
        if (! in_array($locale, ['ca', 'es', 'en'], true)) {
            $this->error('Locale must be ca, es, or en.');

            return self::FAILURE;
        }

        $execute = (bool) $this->option('execute');
        $brandFilter = strtoupper(trim((string) $this->option('brand')));
        $limit = max(0, (int) $this->option('limit'));

        $this->warmCategoryCache();

        $handle = fopen($csv, 'rb');
        if ($handle === false) {
            $this->error("Cannot open {$csv}");

            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            $this->error('CSV is empty.');

            return self::FAILURE;
        }
        $header = array_map(static fn ($h) => trim((string) $h), $header);

        $lineNo = 1;
        while (($cols = fgetcsv($handle)) !== false) {
            $lineNo++;
            if ($cols === [null] || $cols === false) {
                continue;
            }
            if (count($cols) < count($header)) {
                $cols = array_pad($cols, count($header), '');
            }
            /** @var array<string, string> $row */
            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = trim((string) ($cols[$i] ?? ''));
            }

            if ($limit > 0 && ($this->wouldAdd + $this->added) >= $limit) {
                break;
            }

            if ($brandFilter !== '') {
                $brand = strtoupper($row['brand'] ?? '');
                if ($brand !== $brandFilter) {
                    continue;
                }
            }

            $this->importRow($row, $locale, $execute, $lineNo);
        }
        fclose($handle);

        $this->newLine();
        $this->info(sprintf(
            'Done. mode=%s would_add_or_added=%d skipped=%d categories_created=%d',
            $execute ? 'EXECUTE' : 'DRY-RUN',
            $execute ? $this->added : $this->wouldAdd,
            $this->skipped,
            $this->categoriesCreated
        ));
        if ($this->categoryCounts !== []) {
            $this->line('By category_code:');
            arsort($this->categoryCounts);
            foreach ($this->categoryCounts as $code => $n) {
                $exists = isset($this->categoryCache[$code]) ? 'exists' : 'NEW';
                $this->line(sprintf('  %4d  %s (%s)', $n, $code, $exists));
            }
            if ($this->newCategoryCodes !== []) {
                $this->line('New category codes to create: '.implode(', ', array_keys($this->newCategoryCodes)));
            }
        }
        if ($this->skipReasons !== []) {
            $counts = array_count_values($this->skipReasons);
            arsort($counts);
            $this->line('Skip reasons:');
            foreach (array_slice($counts, 0, 15, true) as $reason => $n) {
                $this->line("  {$n}× {$reason}");
            }
        }
        if (! $execute) {
            $this->comment('No DB writes. Re-run with --execute when mapping is approved.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function importRow(array $row, string $locale, bool $execute, int $lineNo): void
    {
        $code = trim($row['code'] ?? '');
        $name = trim($row['name'] ?? '');
        $description = trim($row['description'] ?? '');
        $categoryCode = trim($row['category_code'] ?? '');
        $priceRaw = $row['price'] ?? '';

        if ($code === '') {
            $this->skip('missing code');

            return;
        }
        if ($name === '') {
            $this->skip('missing name');

            return;
        }
        if ($categoryCode === '') {
            $this->skip('missing category_code');

            return;
        }
        if (! is_numeric($priceRaw)) {
            $this->skip('missing/invalid price');

            return;
        }
        $price = round((float) $priceRaw, 2);
        if ($price < 0) {
            $this->skip('negative price');

            return;
        }

        if (Product::query()->where('code', $code)->exists()) {
            $this->skip('duplicate code');

            return;
        }

        $this->categoryCounts[$categoryCode] = ($this->categoryCounts[$categoryCode] ?? 0) + 1;

        if (! $execute) {
            if (! isset($this->categoryCache[$categoryCode]) && ! isset($this->newCategoryCodes[$categoryCode])) {
                $this->newCategoryCodes[$categoryCode] = true;
                $this->categoriesCreated++;
            }
            $this->wouldAdd++;

            return;
        }

        $stock = (int) ($row['stock'] ?? 0);
        $isActive = (($row['is_active'] ?? '1') === '1');
        $categoryLabel = trim($row['category_label'] ?? '');

        DB::transaction(function () use ($code, $name, $description, $categoryCode, $categoryLabel, $price, $locale, $stock, $isActive): void {
            $categoryId = $this->resolveCategoryId($categoryCode, $categoryLabel);

            $product = Product::create([
                'category_id' => $categoryId,
                'variant_group_id' => null,
                'code' => $code,
                'price' => $price,
                'discount_percent' => null,
                'purchase_price' => null,
                'stock' => $stock,
                'weight_kg' => null,
                'is_double_clutch' => false,
                'has_card' => false,
                'security_level' => null,
                'competitor_url' => null,
                'contains_keys' => false,
                'is_extra_keys_available' => false,
                'extra_key_unit_price' => null,
                'is_featured' => false,
                'is_trending' => false,
                'is_active' => $isActive,
            ]);

            CatalogTranslationSync::syncProductTranslations($product, [
                $locale => [
                    'name' => $name,
                    'description' => $description !== '' ? $description : null,
                ],
            ]);

            $this->added++;
        });
    }

    private function resolveCategoryId(string $code, string $label = ''): int
    {
        if (isset($this->categoryCache[$code]) && $this->categoryCache[$code] > 0) {
            return $this->categoryCache[$code];
        }

        $existing = ProductCategory::query()->where('code', $code)->first();
        if ($existing !== null) {
            $this->categoryCache[$code] = (int) $existing->id;

            return (int) $existing->id;
        }

        $fallback = self::CATEGORY_LABELS[$code]['ca'] ?? $code;
        $caName = $label !== '' ? $label : $fallback;
        $category = ProductCategory::create([
            'code' => $code,
            'is_active' => true,
        ]);
        // Only ca for now (operator request: one language). Other locales can be filled later.
        CatalogTranslationSync::syncCategoryTranslations($category, [
            'ca' => ['name' => $caName],
        ]);
        $this->categoryCache[$code] = (int) $category->id;
        $this->categoriesCreated++;

        return (int) $category->id;
    }

    private function warmCategoryCache(): void
    {
        foreach (ProductCategory::query()->get(['id', 'code']) as $cat) {
            $this->categoryCache[(string) $cat->code] = (int) $cat->id;
        }
    }

    private function resolvePath(string $path): ?string
    {
        if ($path === '') {
            return null;
        }
        if (is_readable($path)) {
            return $path;
        }
        $fromBase = base_path($path);
        if (is_readable($fromBase)) {
            return $fromBase;
        }

        return null;
    }

    private function skip(string $reason): void
    {
        $this->skipped++;
        $this->skipReasons[] = $reason;
    }
}
