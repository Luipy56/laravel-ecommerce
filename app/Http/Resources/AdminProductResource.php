<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Product representation for admin (includes category_id and relations for forms). */
class AdminProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'model' => $this->model,
            'variant_group_id' => $this->variant_group_id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'discount_percent' => $this->discount_percent !== null ? (float) $this->discount_percent : null,
            'purchase_price' => $this->purchase_price !== null ? (float) $this->purchase_price : null,
            'stock' => (int) $this->stock,
            'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,
            'is_double_clutch' => (bool) $this->is_double_clutch,
            'has_card' => (bool) $this->has_card,
            'security_level' => $this->security_level,
            'competitor_url' => $this->competitor_url,
            'contains_keys' => (bool) $this->contains_keys,
            'included_keys_count' => $this->included_keys_count !== null ? (int) $this->included_keys_count : null,
            'is_extra_keys_available' => (bool) $this->is_extra_keys_available,
            'extra_key_unit_price' => $this->extra_key_unit_price ? (float) $this->extra_key_unit_price : null,
            'requires_door_hand' => (bool) $this->requires_door_hand,
            'door_hand_admin_label' => $this->door_hand_admin_label,
            'is_featured' => (bool) $this->is_featured,
            'is_trending' => (bool) $this->is_trending,
            'is_active' => (bool) $this->is_active,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'code' => $this->category->code,
                'name' => $this->category->name,
            ]),
            'brand' => $this->whenLoaded('brand', fn () => $this->brand ? [
                'id' => $this->brand->id,
                'code' => $this->brand->code,
                'name' => $this->brand->name,
            ] : null),
            'features' => $this->whenLoaded('features', fn () => $this->features->map(fn ($f) => [
                'id' => $f->id,
                'feature_name_id' => $f->feature_name_id,
                'value' => $f->value,
                'type' => $f->featureName?->name,
                'feature_name_code' => $f->featureName?->code,
            ])),
            'key_colors' => $this->whenLoaded('keyColors', fn () => $this->keyColors->map(fn ($c) => [
                'id' => $c->id,
                'rgb_code' => $c->rgb_code,
                'name' => $c->name,
                'is_active' => (bool) $c->is_active,
            ])->values()->all()),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url,
            ])),
            'translations' => $this->whenLoaded('translations', fn () => $this->translations
                ->keyBy('locale')
                ->map(fn ($t) => ['name' => $t->name, 'description' => $t->description])
                ->all()),
        ];
    }
}
