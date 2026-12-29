<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\ShopSetting;
use App\Support\InstallationAutoPricing;
use App\Models\Pack;
use App\Models\Product;
use App\Models\KeyColor;
use App\Services\Payments\PaymentCompletionService;
use App\Support\DoorHand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartController extends Controller
{
    private const SESSION_CART_KEY = 'cart_lines';

    private const SESSION_CART_INSTALLATION = 'cart_installation_requested';

    /** @return array{shipping_flat_eur: float, total_with_shipping: float} */
    private function cartShippingMeta(float $linesTotal): array
    {
        $flat = ShopSetting::shippingFlatEur();

        return [
            'shipping_flat_eur' => $flat,
            'total_with_shipping' => round($linesTotal + $flat, 2),
        ];
    }

    /**
     * @return array{installation_quote_required: bool, installation_fee_eur: float|null}
     */
    private function installationCartMeta(bool $installationRequested, float $merchandiseTotal): array
    {
        if (! $installationRequested) {
            return [
                'installation_quote_required' => false,
                'installation_fee_eur' => null,
            ];
        }

        $installPricing = InstallationAutoPricing::fromMerged(ShopSetting::allMerged());
        $quoteRequired = $installPricing->quoteRequired($merchandiseTotal);
        $fee = $installPricing->automaticFee($merchandiseTotal);

        return [
            'installation_quote_required' => $quoteRequired,
            'installation_fee_eur' => $fee !== null ? round((float) $fee, 2) : null,
        ];
    }

    public function show(Request $request): JsonResponse
    {
        if ($request->user()) {
            return $this->showDbCart($request->user());
        }

        return $this->showSessionCart($request);
    }

    private function showDbCart($client): JsonResponse
    {
        $cart = Order::query()
            ->where('client_id', $client->id)
            ->where('kind', Order::KIND_CART)
            ->with([
                'lines.product.images',
                'lines.product.features.featureName',
                'lines.product.keyColors.translations',
                'lines.pack.images',
                'lines.pack.items.product',
                'lines.pack.keyColors.translations',
                'lines.keyColor.translations',
                'payments',
            ])
            ->first();
        $lines = $cart ? $this->formatLines($cart->lines) : [];
        $total = $cart ? $cart->lines->sum(fn ($l) => $l->line_total) : 0;
        $paymentsPayload = $cart
            ? $cart->payments->map(fn (Payment $p) => [
                'id' => $p->id,
                'status' => $p->status,
                'gateway' => $p->gateway,
                'gateway_reference' => $p->gateway_reference,
                'payment_method' => $p->payment_method,
            ])->values()->all()
            : [];

        return response()->json([
            'success' => true,
            'data' => array_merge([
                'id' => $cart?->id,
                'lines' => $lines,
                'total' => round($total, 2),
                'installation_requested' => (bool) ($cart?->installation_requested ?? false),
                'payments' => $paymentsPayload,
            ], $this->installationCartMeta((bool) ($cart?->installation_requested ?? false), (float) $total), $this->cartShippingMeta((float) $total)),
        ]);
    }

    /** @return JsonResponse|null 422 response when cart must not change during PSP checkout */
    private function jsonIfCartPspLocked(?Order $cart): ?JsonResponse
    {
        if ($cart && $cart->hasOpenPspCheckoutPayment()) {
            return response()->json([
                'success' => false,
                'message' => __('shop.cart.psp_checkout_in_progress'),
                'code' => 'cart_psp_checkout_locked',
            ], 422);
        }

        return null;
    }

    private function showSessionCart(Request $request): JsonResponse
    {
        $raw = $request->session()->get(self::SESSION_CART_KEY, []);
        $lines = [];
        $total = 0;
        foreach ($raw as $key => $item) {
            $qty = (int) ($item['quantity'] ?? 1);
            $included = $item['included'] ?? true;
            if ($item['product_id'] ?? null) {
                $product = Product::with(['images', 'features.featureName', 'keyColors.translations'])->find($item['product_id']);
                if ($product && $product->is_active) {
                    $unitPrice = $product->effectivePrice();
                    $extraKeysQty = (int) ($item['extra_keys_qty'] ?? 0);
                    $extraKeyPrice = $product->is_extra_keys_available && $product->extra_key_unit_price
                        ? (float) $product->extra_key_unit_price
                        : null;
                    $extraKeysPrice = $extraKeyPrice !== null ? $extraKeysQty * $extraKeyPrice : 0;
                    if (DoorHand::productRequires($product)) {
                        $qty = 1;
                    }
                    $lineTotal = $included ? round($qty * $unitPrice + $extraKeysPrice, 2) : 0;
                    $total += $lineTotal;
                    $doorHand = isset($item['door_hand']) && DoorHand::isValid($item['door_hand'])
                        ? $item['door_hand']
                        : null;
                    $lines[] = [
                        'id' => $key,
                        'product_id' => $product->id,
                        'pack_id' => null,
                        'product' => $this->formatProductForCart($product),
                        'pack' => null,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'extra_keys_qty' => $extraKeysQty,
                        'extra_key_unit_price' => $extraKeyPrice,
                        'line_total' => $lineTotal,
                        'is_included' => $included,
                        'keys_all_same' => false,
                        'key_color_id' => isset($item['key_color_id']) ? (int) $item['key_color_id'] : null,
                        'door_hand' => $doorHand,
                        'pack_door_hands' => null,
                        'door_hand_label' => DoorHand::label($doorHand),
                    ];
                }
            } elseif ($item['pack_id'] ?? null) {
                $pack = Pack::with(['images', 'items.product', 'keyColors.translations'])->find($item['pack_id']);
                if ($pack && $pack->is_active) {
                    $unitPrice = (float) $pack->price;
                    if (DoorHand::packRequiresDoorHands($pack)) {
                        $qty = 1;
                    }
                    $lineTotal = $included ? round($qty * $unitPrice, 2) : 0;
                    $total += $lineTotal;
                    $packDoorHands = DoorHand::normalizePackDoorHands($item['pack_door_hands'] ?? null);
                    $lines[] = [
                        'id' => $key,
                        'product_id' => null,
                        'pack_id' => $pack->id,
                        'product' => null,
                        'pack' => $this->formatPackForCart($pack),
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                        'is_included' => $included,
                        'keys_all_same' => (bool) ($item['keys_all_same'] ?? false),
                        'key_color_id' => isset($item['key_color_id']) ? (int) $item['key_color_id'] : null,
                        'door_hand' => null,
                        'pack_door_hands' => $packDoorHands ? DoorHand::encodePackDoorHands($packDoorHands) : null,
                        'door_hand_label' => $this->formatPackDoorHandLabel($pack, $packDoorHands),
                    ];
                }
            }
        }

        $installationRequested = (bool) $request->session()->get(self::SESSION_CART_INSTALLATION, false);

        return response()->json([
            'success' => true,
            'data' => array_merge([
                'id' => null,
                'lines' => $lines,
                'total' => round($total, 2),
                'installation_requested' => $installationRequested,
                'payments' => [],
            ], $this->installationCartMeta($installationRequested, (float) $total), $this->cartShippingMeta((float) $total)),
        ]);
    }

    /** @return array<string, mixed> */
    private function formatPackForCart(Pack $pack): array
    {
        $firstImage = $pack->relationLoaded('images') ? $pack->images->first() : $pack->images()->first();
        if (! $pack->relationLoaded('items')) {
            $pack->load(['items.product']);
        }

        return [
            'id' => $pack->id,
            'name' => $pack->name,
            'price' => (float) $pack->price,
            'image_url' => $firstImage ? $firstImage->url : null,
            'contains_keys' => (bool) ($pack->contains_keys ?? false),
            'key_colors' => $this->formatAssignedKeyColors($pack),
            'requires_door_hand' => DoorHand::packRequiresDoorHands($pack),
            'door_hand_components' => DoorHand::packProductsRequiringHand($pack)->map(fn (Product $p) => [
                'product_id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function formatProductForCart(Product $product): array
    {
        $firstImage = $product->images->first();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->effectivePrice(),
            'image_url' => $firstImage ? $firstImage->url : null,
            'contains_keys' => (bool) $product->contains_keys,
            'is_extra_keys_available' => (bool) $product->is_extra_keys_available,
            'extra_key_unit_price' => $product->extra_key_unit_price ? (float) $product->extra_key_unit_price : null,
            'requires_door_hand' => (bool) $product->requires_door_hand,
            'features' => $product->features->take(2)->map(fn ($f) => [
                'name' => $f->featureName?->name,
                'value' => $f->value,
            ])->values()->all(),
            'key_colors' => $this->formatAssignedKeyColors($product),
        ];
    }

    /** @return list<array{id: int, rgb_code: string, name: string|null}> */
    private function formatAssignedKeyColors(Product|Pack $owner): array
    {
        if (! $owner->relationLoaded('keyColors')) {
            $owner->load('keyColors.translations');
        }

        return $owner->keyColors
            ->filter(fn (KeyColor $c) => $c->is_active)
            ->map(fn (KeyColor $c) => $c->toPublicArray())
            ->values()
            ->all();
    }

    public function updateInstallation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'installation_requested' => ['required', 'boolean'],
        ]);

        if ($request->user()) {
            $cart = Order::firstOrCreate(
                ['client_id' => $request->user()->id, 'kind' => Order::KIND_CART],
                ['status' => null]
            );
            $cart->load('payments');
            if ($locked = $this->jsonIfCartPspLocked($cart)) {
                return $locked;
            }
            $cart->update([
                'installation_requested' => $validated['installation_requested'],
                'installation_status' => null,
                'installation_price' => null,
            ]);

            return $this->showDbCart($request->user());
        }

        $request->session()->put(self::SESSION_CART_INSTALLATION, $validated['installation_requested']);

        return $this->showSessionCart($request);
    }

    public function addLine(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'pack_id' => ['nullable', 'integer', 'exists:packs,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'key_color_id' => ['nullable', 'integer', 'exists:key_colors,id'],
            'extra_keys_qty' => ['sometimes', 'integer', 'min:0', 'max:99'],
            'door_hand' => ['nullable', 'string', 'in:left,right'],
            'pack_door_hands' => ['nullable', 'array'],
        ]);
        if (($validated['product_id'] ?? null) && ($validated['pack_id'] ?? null)) {
            return response()->json(['success' => false, 'message' => 'Specify product_id or pack_id, not both.'], 422);
        }
        if (! ($validated['product_id'] ?? $validated['pack_id'] ?? null)) {
            return response()->json(['success' => false, 'message' => 'Specify product_id or pack_id.'], 422);
        }

        $product = ($validated['product_id'] ?? null) ? Product::find($validated['product_id']) : null;
        $pack = ($validated['pack_id'] ?? null)
            ? Pack::with(['items.product'])->find($validated['pack_id'])
            : null;
        if ($error = $this->validateKeyColorForLine($product, $pack, $validated['key_color_id'] ?? null)) {
            return $error;
        }
        if ($error = $this->validateExtraKeysForLine($product, $pack, $validated['extra_keys_qty'] ?? 0)) {
            return $error;
        }
        $packDoorHands = DoorHand::normalizePackDoorHands($validated['pack_door_hands'] ?? null);
        if ($error = $this->validateDoorHandForLine($product, $pack, $validated['door_hand'] ?? null, $packDoorHands)) {
            return $error;
        }
        $validated['pack_door_hands'] = $packDoorHands;
        if (DoorHand::productRequires($product) || DoorHand::packRequiresDoorHands($pack)) {
            $validated['quantity'] = 1;
        }

        if ($request->user()) {
            return $this->addLineDb($request->user(), $validated);
        }

        return $this->addLineSession($request, $validated);
    }

    private function addLineDb($client, array $validated): JsonResponse
    {
        $cart = Order::firstOrCreate(
            ['client_id' => $client->id, 'kind' => Order::KIND_CART],
            ['status' => null]
        );
        $cart->load('payments');
        if ($locked = $this->jsonIfCartPspLocked($cart)) {
            return $locked;
        }

        $productId = $validated['product_id'] ?? null;
        $packId = $validated['pack_id'] ?? null;
        $quantity = (int) $validated['quantity'];
        $keyColorId = array_key_exists('key_color_id', $validated) ? $validated['key_color_id'] : null;
        $extraKeysQty = (int) ($validated['extra_keys_qty'] ?? 0);
        $product = $productId ? Product::find($productId) : null;
        $pack = $packId ? Pack::with(['items.product'])->find($packId) : null;
        $doorHand = DoorHand::isValid($validated['door_hand'] ?? null) ? $validated['door_hand'] : null;
        $packDoorHands = $validated['pack_door_hands'] ?? null;
        $forceSeparateLine = DoorHand::productRequires($product) || DoorHand::packRequiresDoorHands($pack);

        $existing = $forceSeparateLine
            ? null
            : $cart->lines()->where('product_id', $productId)->where('pack_id', $packId)->first();
        if ($existing) {
            $updates = ['quantity' => $existing->quantity + $quantity];
            if ($keyColorId !== null || $this->lineInvolvesKeys($existing->product, $existing->pack)) {
                $updates['key_color_id'] = $keyColorId;
            }
            if (array_key_exists('extra_keys_qty', $validated)) {
                $updates['extra_keys_qty'] = $extraKeysQty;
                $updates['extra_key_unit_price'] = $existing->product?->is_extra_keys_available
                    ? $existing->product->extra_key_unit_price
                    : null;
            }
            $existing->update($updates);
            $line = $existing;
        } else {
            $unitPrice = $productId ? $product?->effectivePrice() : ($pack?->price ?? Pack::find($packId)?->price);
            $line = $cart->lines()->create([
                'product_id' => $productId,
                'pack_id' => $packId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'is_included' => true,
                'key_color_id' => $keyColorId,
                'extra_keys_qty' => $extraKeysQty,
                'extra_key_unit_price' => $product?->is_extra_keys_available ? $product->extra_key_unit_price : null,
                'door_hand' => $doorHand,
                'pack_door_hands' => $packDoorHands ? DoorHand::encodePackDoorHands($packDoorHands) : null,
            ]);
        }

        $cart->load([
            'lines.product.images',
            'lines.product.features.featureName',
            'lines.product.keyColors.translations',
            'lines.pack.keyColors.translations',
            'lines.pack.items.product',
            'lines.pack.images',
            'lines.keyColor.translations',
            'payments',
        ]);
        $lines = $this->formatLines($cart->lines);
        $total = $cart->lines->sum(fn ($l) => $l->line_total);
        $installationRequested = (bool) $cart->installation_requested;
        $paymentsPayload = $cart->payments->map(fn (Payment $p) => [
            'id' => $p->id,
            'status' => $p->status,
            'gateway' => $p->gateway,
            'gateway_reference' => $p->gateway_reference,
            'payment_method' => $p->payment_method,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'data' => array_merge([
                'id' => $cart->id,
                'line' => $this->formatLine($line),
                'lines' => $lines,
                'total' => round($total, 2),
                'installation_requested' => $installationRequested,
                'payments' => $paymentsPayload,
            ], $this->installationCartMeta($installationRequested, (float) $total), $this->cartShippingMeta((float) $total)),
        ]);
    }

    private function addLineSession(Request $request, array $validated): JsonResponse
    {
        $productId = $validated['product_id'] ?? null;
        $packId = $validated['pack_id'] ?? null;
        $product = $productId ? Product::find($productId) : null;
        $pack = $packId ? Pack::with(['items.product'])->find($packId) : null;
        $forceSeparateLine = DoorHand::productRequires($product) || DoorHand::packRequiresDoorHands($pack);
        $key = $forceSeparateLine
            ? (($productId ? 'p-'.$productId : 'k-'.$packId).'-dh-'.Str::lower(Str::random(8)))
            : ($productId ? 'p-'.$productId : 'k-'.$packId);
        $session = $request->session();
        $lines = $session->get(self::SESSION_CART_KEY, []);
        $current = (! $forceSeparateLine && isset($lines[$key])) ? $lines[$key] : [
            'quantity' => 0,
            'product_id' => $productId,
            'pack_id' => $packId,
            'included' => true,
            'extra_keys_qty' => 0,
            'keys_all_same' => false,
            'key_color_id' => null,
            'door_hand' => null,
            'pack_door_hands' => null,
        ];
        if (array_key_exists('key_color_id', $validated)) {
            $current['key_color_id'] = $validated['key_color_id'];
        }
        if (array_key_exists('extra_keys_qty', $validated)) {
            $current['extra_keys_qty'] = (int) $validated['extra_keys_qty'];
        }
        if (DoorHand::isValid($validated['door_hand'] ?? null)) {
            $current['door_hand'] = $validated['door_hand'];
        }
        if (! empty($validated['pack_door_hands'])) {
            $current['pack_door_hands'] = DoorHand::encodePackDoorHands($validated['pack_door_hands']);
        }
        $addQty = (int) $validated['quantity'];
        if ($forceSeparateLine) {
            $current['quantity'] = 1;
        } else {
            $current['quantity'] = ($current['quantity'] ?? 0) + $addQty;
        }
        $current['included'] = $current['included'] ?? true;
        $lines[$key] = $current;
        $session->put(self::SESSION_CART_KEY, $lines);

        return $this->showSessionCart($request);
    }

    public function updateLine(Request $request, string $line): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
            'included' => ['sometimes', 'boolean'],
            'extra_keys_qty' => ['sometimes', 'integer', 'min:0', 'max:99'],
            'keys_all_same' => ['sometimes', 'boolean'],
            'key_color_id' => ['nullable', 'integer', 'exists:key_colors,id'],
            'door_hand' => ['nullable', 'string', 'in:left,right'],
            'pack_door_hands' => ['nullable', 'array'],
        ]);
        $quantity = (int) $validated['quantity'];

        if ($request->user()) {
            $orderLine = OrderLine::with(['product', 'pack.items.product', 'order.payments'])->find($line);
            if (! $orderLine || $orderLine->order->client_id !== $request->user()->id || $orderLine->order->kind !== Order::KIND_CART) {
                return response()->json(['success' => false, 'message' => 'Line not found.'], 404);
            }
            if ($locked = $this->jsonIfCartPspLocked($orderLine->order)) {
                return $locked;
            }
            if (array_key_exists('key_color_id', $validated)) {
                if ($error = $this->validateKeyColorForLine($orderLine->product, $orderLine->pack, $validated['key_color_id'])) {
                    return $error;
                }
            }
            $packDoorHands = array_key_exists('pack_door_hands', $validated)
                ? DoorHand::normalizePackDoorHands($validated['pack_door_hands'])
                : (is_array($orderLine->pack_door_hands)
                    ? DoorHand::normalizePackDoorHands($orderLine->pack_door_hands)
                    : null);
            $doorHand = array_key_exists('door_hand', $validated)
                ? ($validated['door_hand'] ?? null)
                : $orderLine->door_hand;
            if (array_key_exists('door_hand', $validated) || array_key_exists('pack_door_hands', $validated)) {
                if ($error = $this->validateDoorHandForLine($orderLine->product, $orderLine->pack, $doorHand, $packDoorHands)) {
                    return $error;
                }
            }
            if (DoorHand::productRequires($orderLine->product) || DoorHand::packRequiresDoorHands($orderLine->pack)) {
                if ($quantity > 0) {
                    $quantity = 1;
                }
            }
            if ($quantity === 0) {
                $orderLine->delete();
            } else {
                $updates = ['quantity' => $quantity];
                if (array_key_exists('included', $validated)) {
                    $updates['is_included'] = $validated['included'];
                }
                if (array_key_exists('extra_keys_qty', $validated)) {
                    $updates['extra_keys_qty'] = $validated['extra_keys_qty'];
                    $updates['extra_key_unit_price'] = $orderLine->product?->is_extra_keys_available
                        ? $orderLine->product->extra_key_unit_price
                        : null;
                }
                if (array_key_exists('keys_all_same', $validated) && $orderLine->pack_id && $orderLine->pack?->contains_keys) {
                    $updates['keys_all_same'] = $validated['keys_all_same'];
                }
                if (array_key_exists('key_color_id', $validated) && $this->lineInvolvesKeys($orderLine->product, $orderLine->pack)) {
                    $updates['key_color_id'] = $validated['key_color_id'];
                }
                if (array_key_exists('door_hand', $validated) && DoorHand::productRequires($orderLine->product)) {
                    $updates['door_hand'] = $doorHand;
                }
                if (array_key_exists('pack_door_hands', $validated) && DoorHand::packRequiresDoorHands($orderLine->pack)) {
                    $updates['pack_door_hands'] = $packDoorHands ? DoorHand::encodePackDoorHands($packDoorHands) : null;
                }
                $orderLine->update($updates);
            }

            return $this->showDbCart($request->user());
        }

        $session = $request->session();
        $lines = $session->get(self::SESSION_CART_KEY, []);
        if (! isset($lines[$line])) {
            return response()->json(['success' => false, 'message' => 'Line not found.'], 404);
        }
        $sessionProduct = ! empty($lines[$line]['product_id']) ? Product::find($lines[$line]['product_id']) : null;
        $sessionPack = ! empty($lines[$line]['pack_id'])
            ? Pack::with(['items.product'])->find($lines[$line]['pack_id'])
            : null;
        if (array_key_exists('key_color_id', $validated)) {
            if ($error = $this->validateKeyColorForLine($sessionProduct, $sessionPack, $validated['key_color_id'])) {
                return $error;
            }
        }
        $packDoorHands = array_key_exists('pack_door_hands', $validated)
            ? DoorHand::normalizePackDoorHands($validated['pack_door_hands'])
            : DoorHand::normalizePackDoorHands($lines[$line]['pack_door_hands'] ?? null);
        $doorHand = array_key_exists('door_hand', $validated)
            ? ($validated['door_hand'] ?? null)
            : ($lines[$line]['door_hand'] ?? null);
        if (array_key_exists('door_hand', $validated) || array_key_exists('pack_door_hands', $validated)) {
            if ($error = $this->validateDoorHandForLine($sessionProduct, $sessionPack, $doorHand, $packDoorHands)) {
                return $error;
            }
        }
        if (DoorHand::productRequires($sessionProduct) || DoorHand::packRequiresDoorHands($sessionPack)) {
            if ($quantity > 0) {
                $quantity = 1;
            }
        }
        if ($quantity === 0) {
            unset($lines[$line]);
        } else {
            $lines[$line]['quantity'] = $quantity;
            if (array_key_exists('included', $validated)) {
                $lines[$line]['included'] = $validated['included'];
            }
            if (array_key_exists('extra_keys_qty', $validated)) {
                $lines[$line]['extra_keys_qty'] = $validated['extra_keys_qty'];
            }
            if (array_key_exists('keys_all_same', $validated) && ! empty($lines[$line]['pack_id'])) {
                $lines[$line]['keys_all_same'] = $validated['keys_all_same'];
            }
            if (array_key_exists('key_color_id', $validated)) {
                $lines[$line]['key_color_id'] = $validated['key_color_id'];
            }
            if (array_key_exists('door_hand', $validated)) {
                $lines[$line]['door_hand'] = $doorHand;
            }
            if (array_key_exists('pack_door_hands', $validated)) {
                $lines[$line]['pack_door_hands'] = $packDoorHands
                    ? DoorHand::encodePackDoorHands($packDoorHands)
                    : null;
            }
        }
        $session->put(self::SESSION_CART_KEY, $lines);

        return $this->showSessionCart($request);
    }

    public function removeLine(Request $request, string $line): JsonResponse
    {
        return $this->updateLine($request->merge(['quantity' => 0]), $line);
    }

    /**
     * Abandon an in-flight PSP checkout (e.g. user returned from Stripe/PayPal cancel URL).
     */
    public function cancelPendingCheckout(Request $request, PaymentCompletionService $paymentCompletionService): JsonResponse
    {
        $client = $request->user();
        $cart = Order::query()
            ->where('client_id', $client->id)
            ->where('kind', Order::KIND_CART)
            ->first();
        if ($cart === null || ! $cart->hasOpenPspCheckoutPayment()) {
            return $this->showDbCart($client);
        }
        DB::transaction(function () use ($paymentCompletionService, $cart): void {
            $paymentCompletionService->revertDeferredCheckoutOnCart($cart->fresh());
        });

        return $this->showDbCart($client);
    }

    public function merge(Request $request): JsonResponse
    {
        $sessionLines = $request->session()->get(self::SESSION_CART_KEY, []);
        $sessionInstallation = (bool) $request->session()->get(self::SESSION_CART_INSTALLATION, false);
        $request->session()->forget(self::SESSION_CART_KEY);
        $request->session()->forget(self::SESSION_CART_INSTALLATION);

        $client = $request->user();
        $cart = Order::firstOrCreate(
            ['client_id' => $client->id, 'kind' => Order::KIND_CART],
            ['status' => null]
        );
        $cart->load('payments');
        if ($locked = $this->jsonIfCartPspLocked($cart)) {
            return $locked;
        }

        foreach ($sessionLines as $item) {
            $productId = $item['product_id'] ?? null;
            $packId = $item['pack_id'] ?? null;
            $qty = (int) ($item['quantity'] ?? 1);
            if (! $productId && ! $packId) {
                continue;
            }
            $product = $productId ? Product::find($productId) : null;
            $pack = $packId ? Pack::with(['items.product'])->find($packId) : null;
            $forceSeparateLine = DoorHand::productRequires($product) || DoorHand::packRequiresDoorHands($pack);
            if ($forceSeparateLine) {
                $qty = 1;
            }
            $doorHand = DoorHand::isValid($item['door_hand'] ?? null) ? $item['door_hand'] : null;
            $packDoorHands = DoorHand::normalizePackDoorHands($item['pack_door_hands'] ?? null);
            $existing = $forceSeparateLine
                ? null
                : $cart->lines()->where('product_id', $productId)->where('pack_id', $packId)->first();
            if ($existing) {
                $updates = ['quantity' => $existing->quantity + $qty];
                if (isset($item['extra_keys_qty'])) {
                    $updates['extra_keys_qty'] = (int) $item['extra_keys_qty'];
                    $existingProduct = $existing->product;
                    $updates['extra_key_unit_price'] = $existingProduct?->is_extra_keys_available ? $existingProduct->extra_key_unit_price : null;
                }
                if (isset($item['keys_all_same']) && $existing->pack_id && $existing->pack?->contains_keys) {
                    $updates['keys_all_same'] = (bool) $item['keys_all_same'];
                }
                if (array_key_exists('key_color_id', $item)) {
                    $updates['key_color_id'] = $item['key_color_id'];
                }
                if (array_key_exists('included', $item)) {
                    $updates['is_included'] = (bool) $item['included'];
                }
                $existing->update($updates);
            } else {
                $unitPrice = $productId ? $product?->effectivePrice() : $pack?->price;
                $extraKeysQty = (int) ($item['extra_keys_qty'] ?? 0);
                $extraKeyUnitPrice = $product?->is_extra_keys_available ? $product->extra_key_unit_price : null;
                $keysAllSame = $packId && $pack?->contains_keys ? (bool) ($item['keys_all_same'] ?? false) : false;
                $cart->lines()->create([
                    'product_id' => $productId,
                    'pack_id' => $packId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'is_included' => (bool) ($item['included'] ?? true),
                    'extra_keys_qty' => $extraKeysQty,
                    'extra_key_unit_price' => $extraKeyUnitPrice,
                    'keys_all_same' => $keysAllSame,
                    'key_color_id' => $item['key_color_id'] ?? null,
                    'door_hand' => $doorHand,
                    'pack_door_hands' => $packDoorHands ? DoorHand::encodePackDoorHands($packDoorHands) : null,
                ]);
            }
        }

        if ($sessionInstallation || $cart->installation_requested) {
            $cart->update([
                'installation_requested' => true,
                'installation_status' => null,
                'installation_price' => null,
            ]);
        }

        return $this->showDbCart($client);
    }

    private function formatLines($lines): array
    {
        return $lines->map(fn ($l) => $this->formatLine($l))->values()->all();
    }

    private function formatLine(OrderLine $line): array
    {
        $product = $line->product;
        $pack = $line->pack;
        $packDoorHands = is_array($line->pack_door_hands) ? $line->pack_door_hands : null;
        $normalizedPackHands = $packDoorHands ? DoorHand::normalizePackDoorHands($packDoorHands) : null;

        return [
            'id' => (string) $line->id,
            'product_id' => $line->product_id,
            'pack_id' => $line->pack_id,
            'product' => $product ? $this->formatProductForCart($product) : null,
            'pack' => $pack ? $this->formatPackForCart($pack) : null,
            'quantity' => $line->quantity,
            'unit_price' => (float) $line->unit_price,
            'extra_keys_qty' => (int) ($line->extra_keys_qty ?? 0),
            'extra_key_unit_price' => $line->extra_key_unit_price !== null ? (float) $line->extra_key_unit_price : null,
            'line_total' => (float) $line->line_total,
            'is_included' => (bool) ($line->is_included ?? true),
            'keys_all_same' => (bool) ($line->keys_all_same ?? false),
            'key_color_id' => $line->key_color_id,
            'key_color_rgb' => $line->key_color_rgb,
            'key_color_name' => $line->key_color_name,
            'key_color' => $this->formatKeyColorForLine($line),
            'door_hand' => DoorHand::isValid($line->door_hand) ? $line->door_hand : null,
            'pack_door_hands' => $normalizedPackHands ? DoorHand::encodePackDoorHands($normalizedPackHands) : null,
            'door_hand_label' => DoorHand::isValid($line->door_hand)
                ? DoorHand::label($line->door_hand)
                : $this->formatPackDoorHandLabel($pack, $normalizedPackHands),
        ];
    }

    /** @return array{id: int, rgb_code: string, name: string|null}|null */
    private function formatKeyColorForLine(OrderLine $line): ?array
    {
        if ($line->key_color_rgb && $line->key_color_name) {
            return [
                'id' => $line->key_color_id,
                'rgb_code' => $line->key_color_rgb,
                'name' => $line->key_color_name,
            ];
        }
        $color = $line->relationLoaded('keyColor') ? $line->keyColor : null;
        if (! $color && $line->key_color_id) {
            $color = KeyColor::query()->with('translations')->find($line->key_color_id);
        }
        if (! $color) {
            return null;
        }

        return [
            'id' => $color->id,
            'rgb_code' => $color->rgb_code,
            'name' => $color->name,
        ];
    }

    private function lineInvolvesKeys(?Product $product, ?Pack $pack): bool
    {
        if ($product) {
            return (bool) $product->contains_keys;
        }
        if ($pack) {
            return (bool) $pack->contains_keys;
        }

        return false;
    }

    private function validateKeyColorForLine(?Product $product, ?Pack $pack, mixed $keyColorId): ?JsonResponse
    {
        if ($keyColorId === null || $keyColorId === '') {
            return null;
        }
        if (! $this->lineInvolvesKeys($product, $pack)) {
            return response()->json(['success' => false, 'message' => 'Key color is not applicable to this item.'], 422);
        }
        $owner = $product ?? $pack;
        $assigned = $owner
            && $owner->keyColors()->where('key_colors.id', (int) $keyColorId)->where('key_colors.is_active', true)->exists();
        if (! $assigned) {
            return response()->json(['success' => false, 'message' => 'Key color is not available for this item.'], 422);
        }

        return null;
    }

    private function validateExtraKeysForLine(?Product $product, ?Pack $pack, int $extraKeysQty): ?JsonResponse
    {
        if ($extraKeysQty === 0) {
            return null;
        }
        if (! $product?->is_extra_keys_available) {
            return response()->json(['success' => false, 'message' => 'Extra keys are not available for this item.'], 422);
        }

        return null;
    }

    /**
     * @param  array<int, string>|null  $packDoorHands
     */
    private function validateDoorHandForLine(?Product $product, ?Pack $pack, mixed $doorHand, ?array $packDoorHands): ?JsonResponse
    {
        if ($product) {
            $msg = DoorHand::validateProductDoorHand($product, $doorHand);
            if ($msg !== null) {
                return response()->json(['success' => false, 'message' => $msg, 'code' => 'door_hand_required'], 422);
            }
        }
        if ($pack) {
            $msg = DoorHand::validatePackDoorHands($pack, $packDoorHands);
            if ($msg !== null) {
                return response()->json(['success' => false, 'message' => $msg, 'code' => 'door_hand_required'], 422);
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>|null  $hands
     */
    private function formatPackDoorHandLabel(?Pack $pack, ?array $hands): string
    {
        if (! $pack || ! $hands) {
            return '';
        }
        $tmp = new OrderLine([
            'pack_id' => $pack->id,
            'pack_door_hands' => DoorHand::encodePackDoorHands($hands),
        ]);
        $tmp->setRelation('pack', $pack);

        return DoorHand::lineDisplaySummary($tmp);
    }
}
