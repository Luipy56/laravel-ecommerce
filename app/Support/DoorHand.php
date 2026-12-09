<?php

namespace App\Support;

use App\Models\OrderLine;
use App\Models\Pack;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Left/right door handing for catalog products (manetas) and pack components.
 */
final class DoorHand
{
    public const LEFT = 'left';

    public const RIGHT = 'right';

    /** @return list<string> */
    public static function values(): array
    {
        return [self::LEFT, self::RIGHT];
    }

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && in_array($value, self::values(), true);
    }

    public static function label(?string $value): string
    {
        if ($value === self::LEFT) {
            return (string) __('shop.door_hand.left');
        }
        if ($value === self::RIGHT) {
            return (string) __('shop.door_hand.right');
        }

        return '';
    }

    /**
     * @return Collection<int, Product>
     */
    public static function packProductsRequiringHand(?Pack $pack): Collection
    {
        if (! $pack) {
            return collect();
        }
        if (! $pack->relationLoaded('items')) {
            $pack->load(['items.product']);
        }

        return $pack->items
            ->map(fn ($item) => $item->product)
            ->filter(fn ($p) => $p && $p->requires_door_hand)
            ->unique('id')
            ->values();
    }

    public static function packRequiresDoorHands(?Pack $pack): bool
    {
        return self::packProductsRequiringHand($pack)->isNotEmpty();
    }

    public static function productRequires(?Product $product): bool
    {
        return (bool) ($product?->requires_door_hand);
    }

    /**
     * Normalize pack_door_hands payload to map product_id (int) => left|right.
     *
     * Accepts either associative map {"12":"left"} or list of {product_id, door_hand}.
     *
     * @return array<int, string>|null  null when input empty/null
     */
    public static function normalizePackDoorHands(mixed $input): ?array
    {
        if ($input === null || $input === '') {
            return null;
        }
        if (! is_array($input)) {
            return null;
        }

        $out = [];
        $isList = array_is_list($input);
        foreach ($input as $key => $value) {
            if ($isList && is_array($value)) {
                $pid = (int) ($value['product_id'] ?? 0);
                $hand = $value['door_hand'] ?? null;
            } else {
                $pid = (int) $key;
                $hand = $value;
            }
            if ($pid <= 0 || ! self::isValid($hand)) {
                continue;
            }
            $out[$pid] = $hand;
        }

        return $out === [] ? null : $out;
    }

    /**
     * Validate product line door_hand. Returns error message or null when OK.
     */
    public static function validateProductDoorHand(?Product $product, mixed $doorHand): ?string
    {
        if (! self::productRequires($product)) {
            if ($doorHand !== null && $doorHand !== '') {
                return (string) __('shop.door_hand.not_applicable');
            }

            return null;
        }
        if (! self::isValid($doorHand)) {
            return (string) __('shop.door_hand.required');
        }

        return null;
    }

    /**
     * Validate pack component door hands. Returns error message or null when OK.
     *
     * @param  array<int, string>|null  $normalizedHands
     */
    public static function validatePackDoorHands(?Pack $pack, ?array $normalizedHands): ?string
    {
        $required = self::packProductsRequiringHand($pack);
        if ($required->isEmpty()) {
            if ($normalizedHands !== null && $normalizedHands !== []) {
                return (string) __('shop.door_hand.not_applicable');
            }

            return null;
        }
        $hands = $normalizedHands ?? [];
        foreach ($required as $product) {
            if (! isset($hands[$product->id]) || ! self::isValid($hands[$product->id])) {
                return (string) __('shop.door_hand.pack_component_required', [
                    'product' => $product->name ?? $product->code ?? (string) $product->id,
                ]);
            }
        }
        // Reject hands for products that do not require them
        foreach ($hands as $pid => $hand) {
            if (! $required->contains(fn (Product $p) => (int) $p->id === (int) $pid)) {
                return (string) __('shop.door_hand.not_applicable');
            }
        }

        return null;
    }

    public static function lineMissingRequiredHand(OrderLine $line): bool
    {
        $product = $line->product;
        $pack = $line->pack;
        if (self::productRequires($product)) {
            return ! self::isValid($line->door_hand);
        }
        if (self::packRequiresDoorHands($pack)) {
            $hands = is_array($line->pack_door_hands) ? $line->pack_door_hands : [];
            $normalized = [];
            foreach ($hands as $k => $v) {
                $normalized[(int) $k] = $v;
            }

            return self::validatePackDoorHands($pack, $normalized) !== null;
        }

        return false;
    }

    /**
     * Human-readable hand summary for PDFs / order UIs (translated).
     */
    public static function lineDisplaySummary(OrderLine $line): string
    {
        if (self::isValid($line->door_hand)) {
            return self::label($line->door_hand);
        }
        $hands = is_array($line->pack_door_hands) ? $line->pack_door_hands : [];
        if ($hands === []) {
            return '';
        }
        $pack = $line->pack;
        if ($pack && ! $pack->relationLoaded('items')) {
            $pack->load(['items.product']);
        }
        $parts = [];
        foreach ($hands as $pid => $hand) {
            if (! self::isValid($hand)) {
                continue;
            }
            $name = '';
            if ($pack) {
                $product = $pack->items->first(fn ($i) => (int) $i->product_id === (int) $pid)?->product;
                $name = $product?->name ?? $product?->code ?? '';
            }
            $label = self::label($hand);
            $parts[] = $name !== '' ? $name.': '.$label : $label;
        }

        return implode('; ', $parts);
    }

    /**
     * Persistable pack_door_hands array (string keys for JSON stability).
     *
     * @param  array<int, string>  $hands
     * @return array<string, string>
     */
    public static function encodePackDoorHands(array $hands): array
    {
        $out = [];
        foreach ($hands as $pid => $hand) {
            $out[(string) (int) $pid] = $hand;
        }

        return $out;
    }
}
