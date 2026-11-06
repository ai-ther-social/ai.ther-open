<?php

declare(strict_types=1);

test('application defaults use ai.ther branding', function () {
    expect(config('trypost.legal.terms_url'))->toBe('https://ai.ther.social/terms')
        ->and(config('trypost.legal.privacy_url'))->toBe('https://ai.ther.social/privacy')
        ->and(config('trypost.user_agent'))->toBe('ai.ther/1.0 (+https://ai.ther.social)');
});

test('cross-origin access is restricted to the application URL by default', function () {
    expect(config('cors.allowed_origins'))->toBe([config('app.url')])
        ->and(config('reverb.apps.apps.0.allowed_origins'))->toBe([parse_url(config('app.url'), PHP_URL_HOST)])
        ->not->toContain('*');
});
