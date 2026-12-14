<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Brand;
use App\Models\Feature;
use App\Models\FeatureName;
use App\Models\Product;
use App\Support\CatalogLocale;
use App\Support\CatalogTranslationSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Idempotent: ensure a brand row exists for each feature value under feature_names.code = brand,
 * then set products.brand_id when the product is linked to that feature. Does not delete features.
 */
final class BrandFromFeatureRemapper
{
    /**
     * @return array{brands_created: int, brands_existing: int, products_updated: int}
     */
    public function remap(): array
    {
        $featureName = FeatureName::query()->where('code', 'brand')->first();
        if ($featureName === null) {
            return ['brands_created' => 0, 'brands_existing' => 0, 'products_updated' => 0];
        }

        $features = Feature::query()
            ->where('feature_name_id', $featureName->id)
            ->with('translations')
            ->get();

        $created = 0;
        $existing = 0;
        $featureIdToBrandId = [];

        foreach ($features as $feature) {
            $displayName = $this->preferredName($feature);
            if ($displayName === null || $displayName === '') {
                continue;
            }

            $brand = $this->findBrandByName($displayName);
            if ($brand === null) {
                $brand = Brand::create([
                    'code' => $this->uniqueCodeFromName($displayName),
                    'is_active' => true,
                ]);
                $byLocale = [];
                foreach (CatalogLocale::SUPPORTED as $locale) {
                    $byLocale[$locale] = ['name' => $displayName];
                }
                CatalogTranslationSync::syncBrandTranslations($brand, $byLocale);
                $created++;
            } else {
                $existing++;
            }
            $featureIdToBrandId[(int) $feature->id] = (int) $brand->id;
        }

        $productsUpdated = 0;
        if ($featureIdToBrandId === []) {
            return [
                'brands_created' => $created,
                'brands_existing' => $existing,
                'products_updated' => 0,
            ];
        }

        $rows = DB::table('product_features')
            ->whereIn('feature_id', array_keys($featureIdToBrandId))
            ->get(['product_id', 'feature_id']);

        foreach ($rows as $row) {
            $brandId = $featureIdToBrandId[(int) $row->feature_id] ?? null;
            if ($brandId === null) {
                continue;
            }
            $updated = Product::query()
                ->where('id', (int) $row->product_id)
                ->where(function ($q) use ($brandId) {
                    $q->whereNull('brand_id')->orWhere('brand_id', '!=', $brandId);
                })
                ->update(['brand_id' => $brandId]);
            $productsUpdated += (int) $updated;
        }

        return [
            'brands_created' => $created,
            'brands_existing' => $existing,
            'products_updated' => $productsUpdated,
        ];
    }

    private function preferredName(Feature $feature): ?string
    {
        foreach (['ca', 'es', 'en'] as $locale) {
            $name = $feature->translatedValue($locale);
            if ($name !== null && trim($name) !== '') {
                return trim($name);
            }
        }

        return null;
    }

    private function findBrandByName(string $name): ?Brand
    {
        $needle = mb_strtolower(trim($name), 'UTF-8');

        return Brand::query()
            ->with('translations')
            ->whereHas('translations', function ($q) use ($needle) {
                $q->whereRaw('LOWER(name) = ?', [$needle]);
            })
            ->first();
    }

    private function uniqueCodeFromName(string $name): string
    {
        $base = Str::slug(str_replace(['&', '/'], ['-and-', '-'], $name));
        if ($base === '') {
            $base = 'brand';
        }
        $base = mb_substr($base, 0, 40);
        $code = $base;
        $i = 2;
        while (Brand::query()->where('code', $code)->exists()) {
            $suffix = '-'.$i;
            $code = mb_substr($base, 0, 50 - strlen($suffix)).$suffix;
            $i++;
        }

        return $code;
    }
}
