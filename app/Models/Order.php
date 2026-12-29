<?php

namespace App\Models;

use App\Support\InstallationAutoPricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'client_id',
        'kind',
        'status',
        'order_date',
        'shipping_date',
        'shipping_price',
        'installation_requested',
        'installation_price',
        'installation_status',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'shipping_date' => 'datetime',
            'shipping_price' => 'decimal:2',
            'installation_requested' => 'boolean',
            'installation_price' => 'decimal:2',
        ];
    }

    public const KIND_CART = 'cart';

    public const KIND_ORDER = 'order';

    public const KIND_LIKE = 'like';

    public const STATUS_PENDING = 'pending';

    /** Order placed; PayPal (or external) payment not captured yet — do not treat as paid/fulfilment queue. */
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_AWAITING_INSTALLATION_PRICE = 'awaiting_installation_price';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_SENT = 'sent';

    public const STATUS_INSTALLATION_PENDING = 'installation_pending';

    public const STATUS_INSTALLATION_CONFIRMED = 'installation_confirmed';

    public const STATUS_RETURNED = 'returned';

    public const INSTALLATION_PENDING = 'pending';

    public const INSTALLATION_PRICED = 'priced';

    public const INSTALLATION_REJECTED = 'rejected';

    /**
     * Legacy default flat shipping (EUR); runtime uses ShopSetting::KEY_SHIPPING_FLAT_EUR.
     */
    public const SHIPPING_FLAT_EUR = 9.0;

    /**
     * Legacy default merchandise ceiling for automatic installation tiers; runtime uses installation_auto_pricing.
     */
    public const INSTALLATION_MERCHANDISE_AUTOMATIC_MAX_EUR = 1000.0;

    /**
     * Tiered installation fee from merchandise subtotal alone (no shipping/installation); null when a manual quote is required.
     * Values come from shop_settings (see InstallationAutoPricing).
     *
     * @param  array<string, mixed>|null  $mergedShopSettings  Pass {@see ShopSetting::DEFAULTS} (or a merged array) in unit tests without a database.
     */
    public static function automaticInstallationFeeFromMerchandiseSubtotal(float $merchandiseSubtotal, ?array $mergedShopSettings = null): ?float
    {
        $merged = $mergedShopSettings ?? ShopSetting::allMerged();

        return InstallationAutoPricing::fromMerged($merged)->automaticFee($merchandiseSubtotal);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'order_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    /** Display reference for admin (e.g. invoices, links). */
    public function getReferenceAttribute(): string
    {
        return 'ORD-'.$this->id;
    }

    public function isCart(): bool
    {
        return $this->kind === self::KIND_CART;
    }

    /**
     * Lines that count toward the payable total (cart “include in order”).
     *
     * @return Collection<int, OrderLine>
     */
    public function payableLines(): Collection
    {
        $lines = $this->relationLoaded('lines') ? $this->lines : $this->lines()->get();

        return $lines->filter(fn (OrderLine $line) => $line->isIncluded())->values();
    }

    public function hasPayableLines(): bool
    {
        return $this->payableLines()->isNotEmpty();
    }

    /**
     * After a cart becomes an order, keep unchecked lines on a client cart
     * so they are not listed or fulfilled with the paid order.
     */
    public function detachExcludedLinesToClientCart(): void
    {
        if ($this->kind !== self::KIND_ORDER || $this->client_id === null) {
            return;
        }

        $excluded = $this->lines()->get()->filter(fn (OrderLine $line) => ! $line->isIncluded());
        if ($excluded->isEmpty()) {
            return;
        }

        $cart = self::query()
            ->where('client_id', $this->client_id)
            ->where('kind', self::KIND_CART)
            ->where('id', '!=', $this->id)
            ->orderBy('id')
            ->first();

        if (! $cart) {
            $cart = self::query()->create([
                'client_id' => $this->client_id,
                'kind' => self::KIND_CART,
                'status' => null,
            ]);
        }

        foreach ($excluded as $line) {
            $line->update(['order_id' => $cart->id]);
        }

        $this->unsetRelation('lines');
    }

    /** Sum of line totals (products/packs only; no order-level installation). */
    public function getLinesSubtotalAttribute(): float
    {
        $lines = $this->relationLoaded('lines') ? $this->lines : $this->lines()->get();

        return round((float) $lines->sum(fn ($l) => (float) $l->line_total), 2);
    }

    /** Full amount due including installation (when priced) and shipping. */
    public function getGrandTotalAttribute(): float
    {
        $base = (float) $this->lines_subtotal;
        if ($this->installation_requested
            && $this->installation_status === self::INSTALLATION_PRICED
            && $this->installation_price !== null) {
            $base += (float) $this->installation_price;
        }
        if ($this->kind === self::KIND_ORDER) {
            $shipping = $this->shipping_price !== null
                ? (float) $this->shipping_price
                : ShopSetting::shippingFlatEur();
            $base += $shipping;
        }

        return round($base, 2);
    }

    /**
     * Amount to charge at PSP checkout: merchandise + priced installation + shipping.
     * Uses persisted {@see $shipping_price} when set (e.g. during checkout), otherwise shop flat rate.
     * Does not depend on {@see $kind} so it matches {@see getGrandTotalAttribute} after shipping is stored on a cart.
     */
    public function amountDueForCheckoutPayment(): float
    {
        $base = (float) $this->lines_subtotal;
        if ($this->installation_requested
            && $this->installation_status === self::INSTALLATION_PRICED
            && $this->installation_price !== null) {
            $base += (float) $this->installation_price;
        }
        $shipping = $this->shipping_price !== null
            ? (float) $this->shipping_price
            : ShopSetting::shippingFlatEur();

        return round($base + $shipping, 2);
    }

    /**
     * True when the cart has an in-flight PSP checkout (lines must not change until resolved).
     */
    public function hasOpenPspCheckoutPayment(): bool
    {
        if ($this->kind !== self::KIND_CART) {
            return false;
        }

        return $this->payments()
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_REQUIRES_ACTION, Payment::STATUS_PROCESSING])
            ->exists();
    }

    public function hasSuccessfulPayment(): bool
    {
        return $this->payments()->successful()->exists();
    }

    /**
     * Client may complete payment (POST pay) when order is confirmed, no payment yet, and
     * installation quote is not required or already priced.
     */
    public function clientMayPay(): bool
    {
        if ($this->kind !== self::KIND_ORDER || $this->hasSuccessfulPayment()) {
            return false;
        }
        if ($this->installation_requested) {
            if ($this->installation_status === self::INSTALLATION_REJECTED) {
                return true;
            }

            return $this->installation_status === self::INSTALLATION_PRICED
                && $this->installation_price !== null;
        }

        return true;
    }

    public function scopeCarts($query)
    {
        return $query->where('kind', self::KIND_CART);
    }

    public function scopeOrders($query)
    {
        return $query->where('kind', self::KIND_ORDER);
    }

    public function scopeLikes($query)
    {
        return $query->where('kind', self::KIND_LIKE);
    }

    /**
     * Ordered milestones for the storefront order detail timeline (derived from current fields).
     *
     * @return list<array{step: string, at: ?string, status_code?: string, installation_status_code?: ?string}>
     */
    public function buildClientStatusTimeline(): array
    {
        if ($this->kind !== self::KIND_ORDER) {
            return [];
        }

        $items = [];

        $items[] = [
            'step' => 'placed',
            'at' => $this->order_date?->toIso8601String(),
        ];

        $successfulPayment = $this->relationLoaded('payments')
            ? $this->payments->filter(fn (Payment $p) => $p->isSuccessful())->sortBy(fn (Payment $p) => $p->paid_at ?? $p->created_at)->first()
            : $this->payments()->successful()->orderBy('paid_at')->orderBy('id')->first();

        if ($successfulPayment && $successfulPayment->paid_at) {
            $items[] = [
                'step' => 'payment_received',
                'at' => $successfulPayment->paid_at->toIso8601String(),
            ];
        }

        if ($this->installation_requested) {
            if ($this->status === self::STATUS_AWAITING_INSTALLATION_PRICE
                || $this->installation_status === self::INSTALLATION_PENDING) {
                $items[] = [
                    'step' => 'installation_quote_pending',
                    'at' => null,
                ];
            } elseif ($this->installation_status === self::INSTALLATION_PRICED && $this->installation_price !== null) {
                $items[] = [
                    'step' => 'installation_price_set',
                    'at' => null,
                ];
            }
        }

        $items[] = [
            'step' => 'current',
            'status_code' => $this->status,
            'installation_status_code' => $this->installation_requested ? $this->installation_status : null,
            'at' => null,
        ];

        if ($this->shipping_date !== null) {
            $items[] = [
                'step' => 'shipping_scheduled',
                'at' => $this->shipping_date->toIso8601String(),
            ];
        }

        return $items;
    }
}
