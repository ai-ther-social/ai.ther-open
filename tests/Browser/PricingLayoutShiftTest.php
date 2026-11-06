<?php

declare(strict_types=1);

use App\Models\Plan;

// Cold Playwright starts on a loaded host exceed the 5s default action timeout;
// the interval toggle is client-rendered after hydration.
pest()->browser()->timeout(15000);

function enablePricingLayoutShiftAnnualPricing(): void
{
    config()->set('trypost.public_registration', true);
    config()->set('trypost.billing.annual_manual_checkout', true);

    foreach (['anjo', 'querubim', 'serafim'] as $slug) {
        Plan::query()->where('slug', $slug)->update([
            'stripe_monthly_price_id' => "price_{$slug}_monthly",
            'stripe_yearly_price_id' => "price_{$slug}_yearly",
        ]);
    }
}

/**
 * Boxes are measured against the document, not the viewport: clicking the
 * switch may scroll the page, and a scroll must not read as a layout shift.
 *
 * @return array<string, mixed>|null
 */
function pricingLayoutShiftGeometry(mixed $page): ?array
{
    return $page->script(<<<'JS'
        (() => {
            const at = (element) => {
                if (!element) return null;

                const rect = element.getBoundingClientRect();

                return {
                    top: Math.round(rect.top + window.scrollY),
                    height: Math.round(rect.height),
                };
            };

            const card = document.querySelector('[data-testid="pricing-plan-querubim"]');

            return {
                card: at(card),
                action: at(card?.querySelector('[data-testid="pricing-register-querubim"]')),
                scrollWidth: document.documentElement.scrollWidth,
                innerWidth: window.innerWidth,
            };
        })()
    JS);
}

function waitForPricingLayoutShiftTestId(mixed $page, string $testId): void
{
    $page->script(<<<JS
        (async () => {
            const selector = '[data-testid="{$testId}"]';

            for (let attempt = 0; attempt < 200; attempt++) {
                const element = document.querySelector(selector);

                if (element && element.getBoundingClientRect().height > 0) return;

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

test('the interval switch never moves the plan action or resizes the card', function (int $width) {
    enablePricingLayoutShiftAnnualPricing();

    $page = visit('/en/pricing')->resize($width, 900);

    waitForPricingLayoutShiftTestId($page, 'pricing-register-querubim');

    $monthly = pricingLayoutShiftGeometry($page);

    expect($monthly)->not->toBeNull();

    $page->click('@pricing-interval-yearly');

    $yearly = pricingLayoutShiftGeometry($page);

    expect($yearly)->not->toBeNull()
        // The button the visitor was aiming at must stay where it was. Sub-pixel
        // rounding is allowed, a real height change is not.
        ->and(abs($yearly['action']['top'] - $monthly['action']['top']))->toBeLessThanOrEqual(2)
        ->and(abs($yearly['card']['height'] - $monthly['card']['height']))->toBeLessThanOrEqual(2)
        ->and($yearly['scrollWidth'])->toBeLessThanOrEqual($yearly['innerWidth']);
})->with([
    'desktop' => [1440],
    'phone' => [390],
]);

test('the monthly card carries the payment chooser and sends Pix and boleto to the yearly plan', function () {
    enablePricingLayoutShiftAnnualPricing();

    $page = visit('/en/pricing');

    waitForPricingLayoutShiftTestId($page, 'pricing-annual-payment-options-querubim');

    $page
        ->assertVisible('@pricing-annual-payment-options-querubim')
        ->assertSee('How would you like to pay?')
        // Only the card is a real monthly choice; Pix and boleto are one-time
        // yearly payments, so on the monthly view they are inert-looking rows
        // that move the switch instead of starting a checkout.
        ->assertSee('Free trial · monthly renewal')
        ->assertScript(
            'document.querySelectorAll("[data-testid=pricing-annual-method-pix-querubim][type=button]").length',
            1,
        )
        ->assertAttributeContains('@pricing-register-querubim', 'href', 'interval=monthly')
        ->click('@pricing-annual-method-pix-querubim')
        ->assertScript(
            'document.querySelector("[data-testid=pricing-interval-yearly]").getAttribute("aria-checked")',
            'true',
        )
        ->assertVisible('@pricing-annual-querubim')
        ->assertAttributeContains('@pricing-annual-method-pix-querubim', 'href', 'interval=yearly')
        ->assertNoJavaScriptErrors();
});
