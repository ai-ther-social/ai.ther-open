<?php

declare(strict_types=1);

use App\Support\Security\RecoveryCodes;

test('generates eight unique and unambiguous codes', function (): void {
    $codes = RecoveryCodes::generate();

    expect($codes)->toHaveCount(RecoveryCodes::Count)
        ->and(array_unique($codes))->toHaveCount(RecoveryCodes::Count);

    foreach ($codes as $code) {
        expect($code)->toMatch('/^[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{10}$/');
    }
});

test('normalizes case, spaces and separators', function (): void {
    expect(RecoveryCodes::normalize(' abcde-23456 '))->toBe('ABCDE23456')
        ->and(RecoveryCodes::normalize('ABCDE23456'))->toBe('ABCDE23456')
        ->and(RecoveryCodes::normalize('abcde 23456'))->toBe('ABCDE23456');
});

test('formats codes in two groups of five and round trips through normalize', function (): void {
    $code = RecoveryCodes::generate()[0];
    $formatted = RecoveryCodes::format($code);

    expect($formatted)->toBe(substr($code, 0, 5).'-'.substr($code, 5))
        ->and(RecoveryCodes::normalize($formatted))->toBe($code);
});
