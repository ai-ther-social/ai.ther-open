<?php

declare(strict_types=1);

test('every application email uses the shared ai ther email layout', function (): void {
    $templates = glob(resource_path('views/mail/*.blade.php'));

    expect($templates)->not->toBeEmpty();

    foreach ($templates as $template) {
        expect(file_get_contents($template))
            ->toContain('<x-email-layout')
            ->not->toContain('linear-gradient')
            ->not->toContain('radial-gradient');
    }
});

test('the shared email components carry the ai ther brand tokens', function (): void {
    $components = collect([
        'email-layout.blade.php',
        'email-button.blade.php',
        'email-note.blade.php',
    ])->map(fn (string $file): string => file_get_contents(
        resource_path("views/components/{$file}"),
    ))->implode("\n");

    expect($components)
        ->toContain('ai.ther')
        ->toContain('#FAF7F1')
        ->toContain('#3A2444')
        ->toContain('#C4276B')
        ->not->toContain('TryPost')
        ->not->toContain('gradient');
});

test('every email logo is a raster asset so clients like gmail render it', function (): void {
    $templates = collect([
        resource_path('views/components/email-layout.blade.php'),
        resource_path('views/vendor/mail/html/header.blade.php'),
    ]);

    foreach ($templates as $template) {
        expect(file_get_contents($template))
            ->toContain('images/aither/logo-email.png')
            ->not->toContain('logo.svg');
    }
});

test('the email logo ships big enough for retina', function (): void {
    $path = public_path('images/aither/logo-email.png');

    expect($path)->toBeFile();

    [$width, $height] = getimagesize($path);

    expect($width)->toBeGreaterThanOrEqual(400)
        ->and($height)->toBeGreaterThanOrEqual(150);
});
