<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BrandFromFeatureRemapper;
use Illuminate\Console\Command;

class RemapBrandsFromFeaturesCommand extends Command
{
    protected $signature = 'brands:remap-from-features';

    protected $description = 'Create brand rows from feature_names.code=brand values and set products.brand_id (idempotent; keeps feature brand)';

    public function handle(BrandFromFeatureRemapper $remapper): int
    {
        $stats = $remapper->remap();
        $this->info(sprintf(
            'Brands created: %d · already existed: %d · products updated: %d',
            $stats['brands_created'],
            $stats['brands_existing'],
            $stats['products_updated'],
        ));

        return self::SUCCESS;
    }
}
