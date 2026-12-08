<?php

declare(strict_types=1);

test('the product slides render one active slide with six navigation dots', function () {
    $page = visit(route('login'));

    $page->assertPresent('@auth-slides');

    $result = $page->script(<<<'JS'
        (() => ({
            dots: document.querySelectorAll('[data-testid="auth-slides"] button').length,
            platforms: document.querySelectorAll('[data-testid="auth-slides"] img').length,
        }))()
    JS);

    expect($result['dots'])->toBe(6)
        ->and($result['platforms'])->toBe(9);
});

test('the product panel sits beside login and register only', function (string $route, bool $hasPanel) {
    config(['trypost.self_hosted' => false]);

    $page = visit(route($route));

    $page->assertVisible('@auth-logo');

    $hasPanel
        ? $page->assertPresent('@auth-slides')
        : $page->assertMissing('@auth-slides');

    $page->assertNoJavaScriptErrors();
})->with([
    ['login', true],
    ['password.request', false],
]);

test('the auth column keeps a 16px gutter without overflow on phones', function (string $route) {
    config(['trypost.self_hosted' => false]);

    $page = visit(route($route))->resize(390, 844);
    $page->assertVisible('@auth-logo');

    $layout = $page->script(<<<'JS'
        (() => {
            const email = document.querySelector('#email').getBoundingClientRect();
            return {
                overflow: document.documentElement.scrollWidth > window.innerWidth,
                left: Math.round(email.left),
                right: Math.round(window.innerWidth - email.right),
                height: Math.round(email.height),
            };
        })()
    JS);

    expect($layout)->toBe(['overflow' => false, 'left' => 16, 'right' => 16, 'height' => 32]);
})->with(['login']);
