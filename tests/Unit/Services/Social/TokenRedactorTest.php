<?php

declare(strict_types=1);

use App\Services\Social\TokenRedactor;

test('redact strips access_token in URL form', function () {
    $input = 'POST https://api.example.com?access_token=abc123xyz&page=1';

    expect(TokenRedactor::redact($input))->toBe('POST https://api.example.com?access_token=[REDACTED]&page=1');
});

test('redact strips access_token in JSON form', function () {
    $input = '{"data":{"access_token":"abc123xyz","expires_in":3600}}';

    expect(TokenRedactor::redact($input))->toBe('{"data":{"access_token":"[REDACTED]","expires_in":3600}}');
});

test('redact strips Bearer authorization header', function () {
    $input = "Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.payload.sig\n";

    expect(TokenRedactor::redact($input))->toBe("Authorization: Bearer [REDACTED]\n");
});

test('redact strips "token" JSON field', function () {
    $input = '{"token":"shhh-secret","other":"keep"}';

    expect(TokenRedactor::redact($input))->toBe('{"token":"[REDACTED]","other":"keep"}');
});

test('redact strips refresh tokens, credentials, and alternate authorization schemes', function () {
    $input = 'refresh_token=refresh123&client_secret=secret123&password=pass123 Authorization: OAuth oauth123 Authorization: Basic basic123 Authorization: Client-ID unsplash123';

    expect(TokenRedactor::redact($input))
        ->toBe('refresh_token=[REDACTED]&client_secret=[REDACTED]&password=[REDACTED] Authorization: OAuth [REDACTED] Authorization: Basic [REDACTED] Authorization: Client-ID [REDACTED]');
});

test('redact strips Bluesky token fields and Telegram bot tokens', function () {
    $input = '{"accessJwt":"access123","refreshJwt":"refresh123"} https://api.telegram.org/bot123456:secret/sendMessage';

    expect(TokenRedactor::redact($input))
        ->toBe('{"accessJwt":"[REDACTED]","refreshJwt":"[REDACTED]"} https://api.telegram.org/bot[REDACTED]/sendMessage');
});

test('redactArray strips sensitive context keys recursively', function () {
    expect(TokenRedactor::redactArray([
        'access_token' => 'access123',
        'nested' => ['client_secret' => 'secret123', 'message' => 'Bearer bearer123'],
    ]))->toEqual([
        'access_token' => '[REDACTED]',
        'nested' => ['client_secret' => '[REDACTED]', 'message' => 'Bearer [REDACTED]'],
    ]);
});

test('redact handles multiple secrets in the same body', function () {
    $input = 'access_token=one&refresh_token=two with Bearer xyz';
    $output = TokenRedactor::redact($input);

    expect($output)->toContain('access_token=[REDACTED]')
        ->toContain('Bearer [REDACTED]');
});

test('redact returns null when input is null', function () {
    expect(TokenRedactor::redact(null))->toBeNull();
});

test('redact returns the input unchanged when nothing matches', function () {
    $input = 'plain log line with no secrets';

    expect(TokenRedactor::redact($input))->toBe($input);
});

test('redact removes credentials from signed URLs and response fragments', function () {
    $input = 'https://example.com/avatar.png?token=secret-token&expires=123 {"api_key":"private-key"}';

    expect(TokenRedactor::redact($input))
        ->toBe('https://example.com/avatar.png?token=[REDACTED]&expires=123 {"api_key":"[REDACTED]"}');
});
