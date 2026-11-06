<?php

declare(strict_types=1);

test('image generation uses the openai provider and no image model override', function () {
    expect(config('ai.default_for_images'))->toBe('openai')
        ->and(config('ai.providers.openai.models'))->not->toHaveKey('image');
});
