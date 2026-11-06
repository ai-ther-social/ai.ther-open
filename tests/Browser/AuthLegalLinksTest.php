<?php

declare(strict_types=1);

test('the login screen shows the legal sentence to a logged out visitor', function () {
    visit(route('login'))
        ->assertVisible('@legal-links')
        ->assertVisible('@legal-source-link')
        ->assertSeeLink('Terms of Service')
        ->assertSeeLink('Privacy Policy')
        ->assertSee('Source code (AGPL-3.0)')
        ->assertSeeLink('License')
        ->assertNoJavaScriptErrors();
});

test('the register screen requires accepting the terms with a checkbox', function () {
    config(['trypost.self_hosted' => false]);

    visit(route('register'))
        ->assertVisible('@register-accept-terms')
        ->assertVisible('@legal-source-link')
        ->assertSeeLink('Terms of Service')
        ->assertSeeLink('Privacy Policy')
        ->assertSee('Source code (AGPL-3.0)')
        ->assertSeeLink('License')
        ->assertNoJavaScriptErrors();
});
