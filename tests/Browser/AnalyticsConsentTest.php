<?php

declare(strict_types=1);

pest()->browser()->timeout(15000);

test('accepting analytics cookies keeps the current page without reloading', function () {
    config()->set('services.gtm.id', 'GTM-TEST');

    $page = visit(route('login'));

    $page->script('window.consentPageMarker = true');
    $page->click('button[data-analytics-consent="granted"]')
        ->assertScript('window.consentPageMarker === true', true)
        ->assertScript('document.getElementById("analytics-consent").hidden', true)
        ->assertScript('document.cookie.includes("analytics_consent=granted")', true)
        ->assertScript('!!document.querySelector("script[src*=\"googletagmanager.com/gtm.js?id=GTM-TEST\"]")', true);
});

test('declining analytics cookies hides the banner without reloading or loading analytics', function () {
    config()->set('services.gtm.id', 'GTM-TEST');

    $page = visit(route('login'));

    $page->script('window.consentPageMarker = true');
    $page->click('button[data-analytics-consent="denied"]')
        ->assertScript('window.consentPageMarker === true', true)
        ->assertScript('document.getElementById("analytics-consent").hidden', true)
        ->assertScript('document.cookie.includes("analytics_consent=denied")', true)
        ->assertScript('!document.querySelector("script[src*=\"googletagmanager.com/gtm.js\"]")', true);
});
