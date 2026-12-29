<?php

namespace App\Support;

use App\Models\Order;

/**
 * Storefront JSON for Stripe/Revolut checkout confirm.
 * The SPA only needs the order id; dumping Eloquent graphs would nest catalog rows.
 */
final class CheckoutConfirmOrderPayload
{
    /**
     * @return array{id: int, status: mixed, kind: mixed}|null
     */
    public static function from(?Order $order): ?array
    {
        if ($order === null) {
            return null;
        }

        return [
            'id' => $order->id,
            'status' => $order->status,
            'kind' => $order->kind,
        ];
    }
}
