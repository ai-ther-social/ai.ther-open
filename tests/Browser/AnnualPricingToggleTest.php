<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;

// Cold Playwright starts on a loaded host exceed the 5s default action
// timeout; the toggle is client-rendered after hydration.
pest()->browser()->timeout(15000);

function enableAnnualPricing(): void
{
    config()->set('trypost.public_registration', true);

    foreach (['anjo', 'querubim', 'serafim'] as $slug) {
        Plan::query()->where('slug', $slug)->update([
            'stripe_monthly_price_id' => "price_{$slug}_monthly",
            'stripe_yearly_price_id' => "price_{$slug}_yearly",
        ]);
    }
}

/**
 * Boxes of the annual-saving sticker and its neighbours. The sticker floats
 * over the switch, so the assertions are geometric: it must live outside the
 * pill, overlap the control's top edge and clear what sits above and below.
 *
 * @return array<string, mixed>|null
 */
function annualSavingStickerGeometry(mixed $page): ?array
{
    return $page->script(<<<'JS'
        (() => {
            const round = (value) => Math.round(value * 10) / 10;
            const box = (element) => {
                const rect = element.getBoundingClientRect();

                return {
                    top: round(rect.top),
                    right: round(rect.right),
                    bottom: round(rect.bottom),
                    left: round(rect.left),
                    width: round(rect.width),
                    height: round(rect.height),
                };
            };
            const badge = document.querySelector('[data-testid="pricing-annual-saving"]');
            const toggle = document.querySelector('[data-testid="pricing-interval-toggle"]');
            const yearly = document.querySelector('[data-testid="pricing-interval-yearly"]');
            const container = toggle?.parentElement?.parentElement ?? null;
            const above = container?.previousElementSibling ?? null;
            const below = container?.nextElementSibling ?? null;

            if (!badge || !toggle || !yearly) return null;

            return {
                yearlyLabel: yearly.textContent.trim(),
                badge: box(badge),
                toggle: box(toggle),
                above: above ? box(above) : null,
                below: below ? box(below) : null,
                innerWidth: window.innerWidth,
                scrollWidth: document.documentElement.scrollWidth,
            };
        })()
    JS);
}

test('the pricing switch advertises the annual discount and links yearly checkouts', function () {
    enableAnnualPricing();

    $page = visit('/en/pricing');

    // The discount is a sticker floating over the switch, so it is visible
    // before the visitor clicks Yearly — not only after the interval changes.
    $page
        ->assertVisible('@pricing-interval-toggle')
        ->assertVisible('@pricing-annual-saving')
        ->assertScript(
            <<<'JS'
                (() => {
                    const text = document.querySelector('[data-testid="pricing-annual-saving"]')?.textContent ?? '';

                    return /\d+\s*%/.test(text);
                })()
            JS,
            true,
        );

    $geometry = annualSavingStickerGeometry($page);

    expect($geometry)->not->toBeNull()
        // The pill reads clean: the sticker is not part of the Yearly option.
        ->and($geometry['yearlyLabel'])->toBe('Yearly')
        // Suspended over the control — above its top edge, still overlapping it.
        ->and($geometry['badge']['top'])->toBeLessThan($geometry['toggle']['top'])
        ->and($geometry['badge']['bottom'])->toBeGreaterThan($geometry['toggle']['top'])
        ->and($geometry['badge']['bottom'])->toBeLessThan($geometry['toggle']['bottom'])
        // Anchored to the switch's top-right corner, never clipped.
        ->and($geometry['badge']['right'])->toBeGreaterThan($geometry['toggle']['right'] - 24)
        ->and($geometry['badge']['left'])->toBeGreaterThanOrEqual(0)
        ->and($geometry['badge']['right'])->toBeLessThanOrEqual($geometry['innerWidth'])
        ->and($geometry['scrollWidth'])->toBeLessThanOrEqual($geometry['innerWidth']);

    // Clear of whatever neighbour sits above and below in this state.
    if ($geometry['above'] !== null) {
        expect($geometry['badge']['top'])->toBeGreaterThanOrEqual($geometry['above']['bottom']);
    }

    if ($geometry['below'] !== null) {
        expect($geometry['badge']['bottom'])->toBeLessThanOrEqual($geometry['below']['top']);
    }

    $page
        ->click('@pricing-interval-yearly')
        ->assertVisible('@pricing-annual-saving');

    $page
        ->assertScript(
            <<<'JS'
                (() => {
                    // ICU renders "R$390" or "R$ 390" depending on the platform,
                    // so compare ignoring every kind of whitespace.
                    const card = document.querySelector('[data-testid="pricing-plan-anjo"]');
                    const strip = (value) => (value ?? '').replace(/\s+/g, '');
                    const text = (selector) => strip(card?.querySelector(selector)?.textContent);
                    const block = card?.querySelector('[data-testid="pricing-annual-anjo"]');
                    const chips = [...(block?.querySelectorAll('span') ?? [])];

                    return text('[data-testid="pricing-annual-price-anjo"]') === 'R$32.50'
                        && text('[data-testid="pricing-annual-total-anjo"]') === 'R$468R$390peryear'
                        // The months-free chip and the percentage badge sit in
                        // the annual price block, not on the switch sticker.
                        && chips.length === 2
                        && !chips[0].textContent.includes('%')
                        && chips[1].textContent.includes('%')
                        && text('[data-testid="pricing-annual-terms-anjo"]') === 'Billedonceayear:R$390.Renewsautomatically,cancelanytime.';
                })()
            JS,
            true,
        )
        ->assertAttributeContains('@pricing-register-anjo', 'href', 'interval=yearly')
        ->assertNoJavaScriptErrors();
});

test('the annual signup keeps its interval through the google login link', function () {
    enableAnnualPricing();
    config([
        'trypost.self_hosted' => false,
        'trypost.google_auth_enabled' => true,
        'services.google-auth.client_id' => 'test-client-id',
        'services.google-auth.client_secret' => 'test-client-secret',
        'services.google-auth.redirect' => 'https://app.trypost.test/auth/google/callback',
    ]);

    visit(route('register', ['plan' => 'anjo', 'interval' => 'yearly']))
        ->assertScript(
            <<<'JS'
                (() => {
                    const link = document.querySelector('a[href*="/auth/google/redirect"]');
                    if (!link) return false;

                    const url = new URL(link.href);
                    return url.searchParams.get('plan') === 'anjo'
                        && url.searchParams.get('interval') === 'yearly';
                })()
            JS,
            true,
        )
        ->assertNoJavaScriptErrors();
});

test('an owner choosing a plan sees one primary action and the annual payment links', function () {
    enableAnnualPricing();
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.annual_manual_checkout', true);

    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id, 'email_verified_at' => now()]);
    $account->update(['owner_id' => $user->id]);
    $this->actingAs($user);

    $page = visit('/en/pricing');

    $page->assertScript(
        'document.querySelectorAll("[data-testid=pricing-register-serafim]").length',
        1,
    )->click('@pricing-interval-yearly')
        ->assertVisible('@pricing-annual-serafim')
        ->assertScript(
            'document.querySelectorAll("[data-testid=pricing-register-serafim]").length',
            1,
        )
        ->assertVisible('@pricing-annual-payment-options-serafim')
        ->assertSee('How would you like to pay?')
        ->assertSee('Card renews yearly. Pix and boleto do not renew.')
        ->assertSee('Pix and boleto grant access once payment is confirmed.')
        ->assertScript('document.querySelectorAll("[data-testid^=pricing-annual-method-] svg").length', 2 * 2 * 3)
        // Pix always goes straight to checkout. Boleto goes to the billing
        // address form first, because Woovi's boleto issuer rejects a charge
        // without a payer address, and this user has none on file. Both keep
        // `method` in the query so the chosen payment survives the redirect.
        ->assertScript(
            <<<'JS'
                (() => {
                    const card = document.querySelector('[data-testid="pricing-plan-serafim"]');
                    const links = [...card.querySelectorAll('a[href*="/app/"]')];
                    const href = (method) =>
                        links
                            .map((link) => new URL(link.href))
                            .find((url) => url.searchParams.get('method') === method);

                    const pix = href('pix');
                    const boleto = href('boleto');

                    return (
                        pix !== undefined &&
                        boleto !== undefined &&
                        pix.pathname === '/app/subscribe' &&
                        boleto.pathname === '/app/billing/address' &&
                        pix.searchParams.get('interval') === 'yearly' &&
                        boleto.searchParams.get('interval') === 'yearly'
                    );
                })()
            JS,
            true,
        )
        ->assertNoJavaScriptErrors();
});

test('a visitor sees all three annual payment methods before signup', function () {
    enableAnnualPricing();
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.annual_manual_checkout', true);

    $page = visit('/en/pricing')->click('@pricing-interval-yearly')
        ->assertVisible('@pricing-annual-payment-options-querubim')
        ->assertSee('How would you like to pay?')
        ->assertSee('After signup, confirm your payment method.')
        ->assertAttributeContains('@pricing-register-querubim', 'href', 'interval=yearly')
        ->assertAttributeContains('@pricing-annual-method-pix-querubim', 'href', 'interval=yearly')
        ->assertAttributeContains('@pricing-annual-method-boleto-querubim', 'href', 'interval=yearly')
        ->assertScript('document.querySelectorAll("[data-testid=pricing-ask-owner-querubim]").length', 0)
        ->assertNoJavaScriptErrors();

    $page->click('@pricing-annual-method-pix-querubim')
        ->assertSee('After signup, choose card for a trial and yearly renewal, or Pix/boleto for one payment')
        ->assertNoJavaScriptErrors();
});

test('an owner with a billing address on file sends boleto straight to checkout', function () {
    enableAnnualPricing();
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.annual_manual_checkout', true);

    $account = Account::factory()->create([
        'billing_tax_id' => '11144477735',
        'billing_zipcode' => '01310-100',
        'billing_street' => 'Avenida Paulista',
        'billing_number' => '1000',
        'billing_city' => 'São Paulo',
        'billing_state' => 'SP',
        'billing_neighborhood' => 'Bela Vista',
    ]);
    $user = User::factory()->create(['account_id' => $account->id, 'email_verified_at' => now()]);
    $account->update(['owner_id' => $user->id]);
    $this->actingAs($user);

    visit('/en/pricing')->click('@pricing-interval-yearly')
        ->assertVisible('@pricing-annual-payment-options-serafim')
        // With a complete address there is nothing to collect, so boleto no
        // longer detours through the address form.
        ->assertScript(
            <<<'JS'
                (() => {
                    const card = document.querySelector('[data-testid="pricing-plan-serafim"]');
                    const links = [...card.querySelectorAll('a[href*="/app/subscribe"]')];
                    return ['pix', 'boleto'].every((method) =>
                        links.some((link) => new URL(link.href).searchParams.get('method') === method),
                    );
                })()
            JS,
            true,
        )
        ->assertNoJavaScriptErrors();
});

test('the annual saving sticker stays legible and unclipped on a phone', function () {
    enableAnnualPricing();

    $page = visit('/en/pricing')->resize(390, 844);

    $page->assertVisible('@pricing-annual-saving');

    $geometry = annualSavingStickerGeometry($page);

    expect($geometry)->not->toBeNull()
        ->and($geometry['yearlyLabel'])->toBe('Yearly')
        // Still a sticker: above the control's top edge but overlapping it.
        ->and($geometry['badge']['top'])->toBeLessThan($geometry['toggle']['top'])
        ->and($geometry['badge']['bottom'])->toBeGreaterThan($geometry['toggle']['top'])
        ->and($geometry['badge']['height'])->toBeGreaterThan(0)
        // No horizontal overflow.
        ->and($geometry['badge']['left'])->toBeGreaterThanOrEqual(0)
        ->and($geometry['badge']['right'])->toBeLessThanOrEqual($geometry['innerWidth'])
        ->and($geometry['scrollWidth'])->toBeLessThanOrEqual($geometry['innerWidth'])
        ->and($geometry['innerWidth'])->toBe(390);

    // Clear of whatever neighbour sits above and below in this state.
    if ($geometry['above'] !== null) {
        expect($geometry['badge']['top'])->toBeGreaterThanOrEqual($geometry['above']['bottom']);
    }

    if ($geometry['below'] !== null) {
        expect($geometry['badge']['bottom'])->toBeLessThanOrEqual($geometry['below']['top']);
    }
});

test('refunded Pix annual billing does not claim a monthly charge', function () {
    config()->set('trypost.self_hosted', false);

    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id, 'email_verified_at' => now()]);
    $account->update(['owner_id' => $user->id, 'plan_id' => Plan::query()->where('slug', 'querubim')->firstOrFail()->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $user->id]);
    $user->update(['current_workspace_id' => $workspace->id]);
    AnnualPayment::factory()->create([
        'account_id' => $account->id,
        'plan_id' => $account->plan_id,
        'status' => 'refunded',
        'method' => 'pix',
        'amount_cents' => 89000,
        'paid_at' => now()->subDay(),
        'access_ends_at' => now()->addYear(),
    ]);
    $this->actingAs($user);

    visit('/app/settings/account/billing')
        ->assertSee('Refunded')
        ->assertSee('Last annual payment by Pix (one-time, 12 months):')
        ->assertSee('No active billing')
        ->assertDontSee('Billed monthly')
        ->assertNoJavaScriptErrors();
});

test('active Pix annual pricing leads to billing instead of a card plan swap', function () {
    enableAnnualPricing();
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.annual_manual_checkout', true);

    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id, 'email_verified_at' => now()]);
    $account->update(['owner_id' => $user->id, 'plan_id' => Plan::query()->where('slug', 'querubim')->firstOrFail()->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $user->id]);
    $user->update(['current_workspace_id' => $workspace->id]);
    AnnualPayment::factory()->create([
        'account_id' => $account->id,
        'plan_id' => $account->plan_id,
        'status' => 'paid',
        'method' => 'pix',
        'amount_cents' => 89000,
        'paid_at' => now()->subDay(),
        'access_ends_at' => now()->addYear(),
    ]);
    $this->actingAs($user);

    visit('/en/pricing?interval=yearly')
        ->assertSee('View your annual access')
        ->assertScript('document.querySelectorAll("a[href*=\"/app/settings/account/billing\"]").length > 0', true)
        ->assertDontSee('Renews automatically, cancel anytime')
        ->assertNoJavaScriptErrors();
});
