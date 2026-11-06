<?php

declare(strict_types=1);

namespace App\Support\Billing;

use RuntimeException;

/**
 * Cashier attaches its webhook signature middleware only when
 * `cashier.webhook.secret` is set. With Stripe configured and no secret, the
 * `/stripe/webhook` endpoint would accept unsigned payloads that can change
 * subscription state, so production must fail loud instead of running.
 */
final class RequireStripeWebhookSecret
{
    public static function assert(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        if (blank(config('cashier.secret')) || filled(config('cashier.webhook.secret'))) {
            return;
        }

        throw new RuntimeException(
            'STRIPE_WEBHOOK_SECRET must be set when STRIPE_SECRET is configured. '
            .'Without it Stripe webhook signatures are not verified.',
        );
    }
}
