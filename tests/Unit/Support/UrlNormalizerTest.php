<?php

declare(strict_types=1);

use App\Support\UrlNormalizer;

test('adds a default scheme to a scheme-less host', function () {
    expect(UrlNormalizer::withDefaultScheme('example.com/path'))
        ->toBe('https://example.com/path');
});

test('leaves an explicit scheme untouched', function () {
    expect(UrlNormalizer::withDefaultScheme('http://example.com'))
        ->toBe('http://example.com');
});

test('does not fabricate a URL out of an email address', function () {
    expect(UrlNormalizer::withDefaultScheme('person@example.com'))
        ->toBe('person@example.com');
});

test('passes non-strings through unchanged', function () {
    expect(UrlNormalizer::withDefaultScheme(null))->toBeNull()
        ->and(UrlNormalizer::withDefaultScheme(42))->toBe(42);
});
