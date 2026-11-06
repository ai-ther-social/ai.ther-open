<?php

declare(strict_types=1);

pest()->browser()->timeout(15000);

/**
 * Espera o data-testid montar e medir (a marca é pintada pelo SPA).
 */
function waitForBrandMark(mixed $page): void
{
    $page->script(<<<'JS'
        (async () => {
            for (let i = 0; i < 100; i++) {
                const icon = document.querySelector('a[aria-label="ai.ther"] img');
                const name = document.querySelector('a[aria-label="ai.ther"] span > span');

                if (icon && name && icon.getBoundingClientRect().height > 0 && name.getBoundingClientRect().height > 0) {
                    return;
                }

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

/**
 * @return array{symbol: float, name: float, ratio: float, clipped: float|null}
 */
function brandMarkMetrics(mixed $page): array
{
    $raw = $page->script(<<<'JS'
        (() => {
            const link = document.querySelector('a[aria-label="ai.ther"]');

            if (! link) {
                return null;
            }

            const icon = link.querySelector('img');
            const name = link.querySelector('span > span');
            const parent = link.parentElement;

            if (! icon || ! name) {
                return null;
            }

            const iconRect = icon.getBoundingClientRect();
            const nameRect = name.getBoundingClientRect();

            return {
                symbol: iconRect.height,
                name: nameRect.height,
                ratio: nameRect.height > 0 ? iconRect.height / nameRect.height : 0,
                clipped: parent
                    ? Math.max(link.getBoundingClientRect().right - parent.getBoundingClientRect().right, 0)
                    : null,
            };
        })()
    JS);

    expect($raw)->not->toBeNull();

    return [
        'symbol' => (float) $raw['symbol'],
        'name' => (float) $raw['name'],
        'ratio' => (float) $raw['ratio'],
        'clipped' => $raw['clipped'] === null ? null : (float) $raw['clipped'],
    ];
}

it('keeps the symbol bigger than the name on every marketing surface', function (string $path, int $width, int $height): void {
    $page = visit($path)->resize($width, $height);

    waitForBrandMark($page);

    $metrics = brandMarkMetrics($page);

    expect($metrics['symbol'])->toBeGreaterThan(0)
        ->and($metrics['ratio'])->toBeGreaterThanOrEqual(2.0)
        ->and($metrics['ratio'])->toBeLessThanOrEqual(2.5)
        ->and($metrics['clipped'])->toBeLessThanOrEqual(1)
        ->and($page->script('document.documentElement.scrollWidth - window.innerWidth'))->toBeLessThanOrEqual(2);

    expect($page->script('document.querySelector(\'a[aria-label="ai.ther"] img\').src === document.querySelector(\'link[rel="icon"]\').href'))
        ->toBeTrue();

    if ($path === '/') {
        expect($page->script('document.querySelector(\'footer a[aria-label="ai.ther"] img\').src === document.querySelector(\'link[rel="icon"]\').href'))
            ->toBeTrue();
    }
})->with([
    'home mobile' => ['/', 390, 844],
    'home desktop' => ['/', 1440, 900],
    'pricing mobile' => ['/pricing', 390, 844],
    'pricing desktop' => ['/pricing', 1440, 900],
    'docs desktop' => ['/docs', 1440, 900],
]);

it('renders the symbol-only mark on the auth screens', function (): void {
    $page = visit('/login')->resize(1440, 900);

    waitForBrandMark($page);

    $metrics = brandMarkMetrics($page);

    expect($metrics['ratio'])->toBeGreaterThanOrEqual(2.1)
        ->and($metrics['ratio'])->toBeLessThanOrEqual(2.5)
        ->and($metrics['clipped'])->toBeLessThanOrEqual(1);
});
