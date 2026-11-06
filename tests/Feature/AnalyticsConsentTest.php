<?php

declare(strict_types=1);

test('analytics scripts are not rendered without explicit consent', function () {
    config(['services.gtm.id' => 'GTM-TEST']);

    $this->get(route('login'))
        ->assertDontSee('googletagmanager.com/gtm.js?id=GTM-TEST')
        ->assertDontSee('googletagmanager.com/ns.html?id=GTM-TEST');
});

test('analytics scripts are rendered after explicit consent', function () {
    config(['services.gtm.id' => 'GTM-TEST']);

    $this->withCookie('analytics_consent', 'granted')
        ->get(route('login'))
        ->assertSee('googletagmanager.com/gtm.js?id=GTM-TEST')
        ->assertSee('googletagmanager.com/ns.html?id=GTM-TEST');
});

test('posthog enabled configuration treats string false as false', function () {
    $previousValue = getenv('POSTHOG_ENABLED');
    putenv('POSTHOG_ENABLED=false');

    try {
        $services = require base_path('config/services.php');
    } finally {
        if ($previousValue === false) {
            putenv('POSTHOG_ENABLED');
        } else {
            putenv("POSTHOG_ENABLED={$previousValue}");
        }
    }

    expect($services['posthog']['enabled'])->toBeFalse();
});
