<?php

declare(strict_types=1);

use App\Support\Billing\RequireStripeWebhookSecret;

test('production refuses to run when Stripe is configured without a webhook secret', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config()->set('cashier.secret', 'sk_test_fake');
    config()->set('cashier.webhook.secret', '');

    expect(fn () => RequireStripeWebhookSecret::assert())->toThrow(RuntimeException::class);
});

test('the webhook secret guard passes in production when the secret is set', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config()->set('cashier.secret', 'sk_test_fake');
    config()->set('cashier.webhook.secret', 'whsec_fake');

    RequireStripeWebhookSecret::assert();
})->throwsNoExceptions();

test('the webhook secret guard passes when Stripe is not configured', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config()->set('cashier.secret', '');
    config()->set('cashier.webhook.secret', '');

    RequireStripeWebhookSecret::assert();
})->throwsNoExceptions();

test('the webhook secret guard is inert outside production', function () {
    config()->set('cashier.secret', 'sk_test_fake');
    config()->set('cashier.webhook.secret', '');

    RequireStripeWebhookSecret::assert();
})->throwsNoExceptions();
