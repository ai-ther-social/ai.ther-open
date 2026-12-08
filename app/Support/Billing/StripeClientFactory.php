<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Laravel\Cashier\Cashier;
use RuntimeException;
use Stripe\StripeClient;

class StripeClientFactory
{
    public function isConfigured(): bool
    {
        return filled(config('cashier.secret'));
    }

    public function make(): StripeClient
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        return Cashier::stripe();
    }
}
