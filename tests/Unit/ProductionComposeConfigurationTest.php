<?php

declare(strict_types=1);

test('production compose exposes cloud billing configuration', function () {
    $compose = file_get_contents(base_path('compose.prod.yaml'));

    expect($compose)
        ->toContain('SELF_HOSTED: ${SELF_HOSTED:-true}')
        ->toContain('ALLOW_MULTIPLE_SOCIAL_ACCOUNTS: ${ALLOW_MULTIPLE_SOCIAL_ACCOUNTS:-true}')
        ->toContain('X_DEFUSE_LINKS: ${X_DEFUSE_LINKS:-false}')
        ->toContain('STRIPE_KEY: ${STRIPE_KEY:-}')
        ->toContain('STRIPE_SECRET: ${STRIPE_SECRET:-}')
        ->toContain('STRIPE_WEBHOOK_SECRET: ${STRIPE_WEBHOOK_SECRET:-}')
        ->toContain('CASHIER_CURRENCY: ${CASHIER_CURRENCY:-brl}')
        ->toContain('CASHIER_CURRENCY_LOCALE: ${CASHIER_CURRENCY_LOCALE:-pt_BR}')
        ->toContain('REQUIRE_CARD_FOR_TRIAL: ${REQUIRE_CARD_FOR_TRIAL:-true}')
        ->toContain('CASHIER_TRIAL_DAYS: ${CASHIER_TRIAL_DAYS:-7}')
        ->toContain('STRIPE_ANJO_MONTHLY: ${STRIPE_ANJO_MONTHLY:-}')
        ->toContain('STRIPE_ANJO_YEARLY: ${STRIPE_ANJO_YEARLY:-}')
        ->toContain('STRIPE_ANJO_FOUNDER_COUPON_ID: ${STRIPE_ANJO_FOUNDER_COUPON_ID:-}')
        ->toContain('STRIPE_QUERUBIM_MONTHLY: ${STRIPE_QUERUBIM_MONTHLY:-}')
        ->toContain('STRIPE_QUERUBIM_YEARLY: ${STRIPE_QUERUBIM_YEARLY:-}')
        ->toContain('STRIPE_SERAFIM_MONTHLY: ${STRIPE_SERAFIM_MONTHLY:-}')
        ->toContain('STRIPE_SERAFIM_YEARLY: ${STRIPE_SERAFIM_YEARLY:-}');
});

test('production compose exposes smtp configuration', function () {
    $compose = file_get_contents(base_path('compose.prod.yaml'));

    expect($compose)
        ->toContain('MAIL_MAILER: ${MAIL_MAILER:?Set MAIL_MAILER to a real production transport}')
        ->toContain('MAIL_SCHEME: ${MAIL_SCHEME:-}')
        ->toContain('MAIL_HOST: ${MAIL_HOST:-}')
        ->toContain('MAIL_PORT: ${MAIL_PORT:-}')
        ->toContain('MAIL_USERNAME: ${MAIL_USERNAME:-}')
        ->toContain('MAIL_PASSWORD: ${MAIL_PASSWORD:-}')
        ->toContain('MAIL_FROM_ADDRESS: ${MAIL_FROM_ADDRESS:?Set MAIL_FROM_ADDRESS}');
});
