<?php

namespace App\Services\Payments\Stripe;

use Stripe\Checkout\Session as StripeCheckoutSession;
use Stripe\StripeClient;

/**
 * Loads a Stripe Checkout Session for the storefront confirm endpoint.
 */
class StripeCheckoutSessionRetriever
{
    public function retrieve(string $sessionId): StripeCheckoutSession
    {
        /** @var string $secret */
        $secret = config('services.stripe.secret');
        $stripe = new StripeClient($secret);

        return $stripe->checkout->sessions->retrieve($sessionId, []);
    }
}
