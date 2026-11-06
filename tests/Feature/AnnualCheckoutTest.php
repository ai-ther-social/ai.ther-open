<?php

declare(strict_types=1);

use App\Listeners\StripeEventListener;
use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\AnnualCheckout;
use Carbon\CarbonImmutable;
use Laravel\Cashier\Console\WebhookCommand;
use Laravel\Cashier\Events\WebhookReceived;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

beforeEach(function (): void {
    config(['trypost.self_hosted' => false, 'trypost.billing.annual_manual_checkout' => true]);
    $this->account = Account::factory()->create(['stripe_id' => 'cus_annual_test']);
    $this->user = User::factory()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $this->user->id]);
    $this->plan = Plan::query()->where('slug', 'querubim')->firstOrFail();
    $this->plan->update(['annual_price_cents' => 39000, 'stripe_yearly_price_id' => 'price_yearly']);
});

test('Cashier registers subscription and annual payment events for webhook endpoints', function (): void {
    expect(config('cashier.webhook.events'))->toContain(...WebhookCommand::DEFAULT_EVENTS)
        ->toContain(
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
            'charge.refunded',
        );
});

test('annual manual checkout is opt in and limited to yearly owner purchases', function (): void {
    config(['trypost.billing.annual_manual_checkout' => false]);
    $this->actingAs($this->user)->get(route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly', 'method' => 'pix']))->assertNotFound();

    config(['trypost.billing.annual_manual_checkout' => true]);
    $this->actingAs($this->user)->get(route('app.subscribe', ['plan' => 'querubim', 'interval' => 'monthly', 'method' => 'pix']))->assertUnprocessable();
    $this->actingAs($this->user)->get(route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly', 'method' => 'card']))->assertUnprocessable();
});

test('a pending annual payment prevents a concurrent card subscription checkout', function (): void {
    AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_pending_boleto',
        'method' => 'boleto',
    ]);

    $this->actingAs($this->user)
        ->get(route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly']))
        ->assertConflict();
});

test('annual checkout refuses payment before its one-year access would exceed the MySQL timestamp ceiling', function (): void {
    $this->travelTo(CarbonImmutable::parse('2037-01-20 00:00:00', 'UTC'));

    expect(fn () => app(AnnualCheckout::class)->start($this->account, $this->plan, 'pix'))
        ->toThrow(UnexpectedValueException::class, 'Annual access would exceed the supported payment date range.');
    expect($this->account->annualPayments()->count())->toBe(0);
});

test('voucher generation does not grant annual access; confirmed payment does once', function (): void {
    $payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_annual_1',
        'amount_cents' => 39000,
        'method' => 'boleto',
    ]);
    $session = [
        'id' => 'cs_annual_1', 'mode' => 'payment', 'customer' => 'cus_annual_test',
        'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'unpaid',
        'payment_intent' => 'pi_annual_1', 'metadata' => ['annual_payment_id' => $payment->id],
    ];

    $listener = app(StripeEventListener::class);
    $send = function (string $type, string $id) use ($listener, &$session): void {
        $listener->handle(new WebhookReceived(['id' => $id, 'type' => $type, 'data' => ['object' => $session]]));
    };

    $send('checkout.session.completed', 'evt_annual_unpaid');
    expect($payment->fresh()->status)->toBe('pending');
    expect($this->account->fresh()->hasAppAccess())->toBeFalse();

    $session['payment_status'] = 'paid';
    $send('checkout.session.async_payment_succeeded', 'evt_annual_paid');
    $payment->refresh();
    expect($payment->status)->toBe('paid');
    expect($payment->access_ends_at->toDateString())->toBe($payment->paid_at->copy()->addYearNoOverflow()->toDateString());
    expect($this->account->fresh()->hasAppAccess())->toBeTrue();

    $firstEnd = $payment->access_ends_at->toDateTimeString();
    $send('checkout.session.async_payment_succeeded', 'evt_annual_paid_duplicate');
    expect($payment->fresh()->access_ends_at->toDateTimeString())->toBe($firstEnd);

    $listener->handle(new WebhookReceived(['id' => 'evt_annual_refund', 'type' => 'charge.refunded',
        'data' => ['object' => ['payment_intent' => 'pi_annual_1', 'refunded' => true]]]));
    expect($this->account->fresh()->hasAppAccess())->toBeFalse();
});

test('billing exposes the refunded annual purchase instead of presenting a monthly subscription', function (): void {
    $this->account->update(['plan_id' => $this->plan->id]);
    $this->account->forceFill(['stripe_id' => null])->save();
    $this->user->update(['email_verified_at' => now()]);
    $workspace = Workspace::factory()->create(['account_id' => $this->account->id, 'user_id' => $this->user->id]);
    $this->user->update(['current_workspace_id' => $workspace->id]);
    $payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'status' => 'refunded',
        'amount_cents' => 89000,
        'method' => 'pix',
        'paid_at' => now()->subDay(),
        'access_ends_at' => now()->addYear(),
    ]);

    $this->actingAs($this->user)->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('hasSubscription', false)
            ->where('billingInterval', null)
            ->where('annualPayment', null)
            ->where('lastAnnualPayment.status', 'refunded')
            ->where('lastAnnualPayment.method', 'pix')
            ->where('lastAnnualPayment.amount_cents', $payment->amount_cents));

    expect($this->account->fresh()->hasAppAccess())->toBeFalse();
});

test('a paid Pix or boleto purchase exposes its actual one-time amount and no card billing', function (string $method): void {
    $this->account->update(['plan_id' => $this->plan->id]);
    $this->account->forceFill(['stripe_id' => null])->save();
    $this->user->update(['email_verified_at' => now()]);
    $workspace = Workspace::factory()->create(['account_id' => $this->account->id, 'user_id' => $this->user->id]);
    $this->user->update(['current_workspace_id' => $workspace->id]);
    AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'status' => 'paid',
        'amount_cents' => 89000,
        'method' => $method,
        'paid_at' => now()->subDay(),
        'access_ends_at' => now()->addYear(),
    ]);

    $this->actingAs($this->user)->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('hasSubscription', true)
            ->where('billingInterval', null)
            ->where('annualPayment.method', $method)
            ->where('annualPayment.amount_cents', 89000)
            ->where('defaultPaymentMethod', null));

    $this->actingAs($this->user)->get(route('app.billing.index', ['interval' => 'yearly']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('annualPrepaidActive', true));
})->with(['pix', 'boleto']);

test('a refunded annual owner returns to annual plan selection while historical reads stay available', function (): void {
    $this->account->forceFill(['stripe_id' => null])->save();
    $this->user->update(['email_verified_at' => now()]);
    $workspace = Workspace::factory()->create(['account_id' => $this->account->id, 'user_id' => $this->user->id]);
    $this->user->update(['current_workspace_id' => $workspace->id]);
    AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'status' => 'refunded',
        'paid_at' => now()->subDay(),
        'access_ends_at' => now()->addYear(),
    ]);

    $this->actingAs($this->user)->get(route('app.calendar'))
        ->assertRedirect(route('app.billing.index', ['interval' => 'yearly']));
    $this->actingAs($this->user)->get(route('app.billing.index', ['interval' => 'yearly']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('recoveryReason', 'refunded'));
    $this->actingAs($this->user)->get(route('app.billing.index'))->assertOk();
});

test('a newer canceled card subscription does not inherit an older Pix refund label', function (): void {
    $this->account->update(['plan_id' => $this->plan->id]);
    $this->account->forceFill(['stripe_id' => null])->save();
    $this->user->update(['email_verified_at' => now()]);
    $workspace = Workspace::factory()->create(['account_id' => $this->account->id, 'user_id' => $this->user->id]);
    $this->user->update(['current_workspace_id' => $workspace->id]);
    AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'status' => 'refunded',
        'paid_at' => now()->subMonth(),
        'access_ends_at' => now()->addYear(),
    ]);
    $this->account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'canceled',
        'stripe_price' => 'price_yearly',
        'ends_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user)->get(route('app.calendar'))
        ->assertRedirect(route('marketing.pricing'));
    $this->actingAs($this->user)->get(route('marketing.pricing'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('recoveryReason', 'subscription_ended'));
    $this->actingAs($this->user)->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('hasSubscription', false)
            ->where('lastAnnualPayment', null)
            ->where('billingInterval', null));
});

test('asynchronous failure closes the pending payment without granting access', function (): void {
    $payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_annual_failed',
        'amount_cents' => 39000,
    ]);

    config(['trypost.billing.annual_manual_checkout' => false]);
    app(StripeEventListener::class)->handle(new WebhookReceived([
        'id' => 'evt_annual_failed', 'type' => 'checkout.session.async_payment_failed',
        'data' => ['object' => [
            'id' => 'cs_annual_failed', 'mode' => 'payment', 'customer' => 'cus_annual_test',
            'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'unpaid',
            'metadata' => ['annual_payment_id' => $payment->id],
        ]],
    ]));

    expect($payment->fresh()->status)->toBe('failed');
    expect($this->account->fresh()->hasAppAccess())->toBeFalse();
});

test('an unrelated or altered checkout session cannot grant access', function (): void {
    $payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id, 'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_expected', 'amount_cents' => 39000,
    ]);

    expect(fn () => app(AnnualCheckout::class)->fulfill([
        'id' => 'cs_other', 'mode' => 'payment', 'customer' => 'cus_annual_test',
        'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'paid',
        'metadata' => ['annual_payment_id' => $payment->id],
    ], 'checkout.session.completed'))->toThrow(UnexpectedValueException::class);

    expect($this->account->fresh()->hasAppAccess())->toBeFalse();
});

test('a full refund arriving before payment success cannot grant annual access', function (): void {
    config(['cashier.secret' => 'sk_test_local_only']);
    $payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_refund_first',
        'amount_cents' => 39000,
    ]);
    $originalClient = ApiRequestor::httpClient();
    $fakeClient = new class($payment->id) implements ClientInterface
    {
        public function __construct(public string $paymentId) {}

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            return [json_encode([
                'id' => 'pi_refund_first', 'object' => 'payment_intent',
                'customer' => 'cus_annual_test', 'amount' => 39000,
                'metadata' => ['annual_payment_id' => $this->paymentId],
            ]), 200, ['Request-Id' => 'req_refund_first']];
        }
    };

    ApiRequestor::setHttpClient($fakeClient);

    try {
        $listener = app(StripeEventListener::class);
        $listener->handle(new WebhookReceived([
            'id' => 'evt_refund_first', 'type' => 'charge.refunded',
            'data' => ['object' => ['payment_intent' => 'pi_refund_first', 'refunded' => true]],
        ]));

        expect($payment->fresh()->status)->toBe('refunded');

        $listener->handle(new WebhookReceived([
            'id' => 'evt_success_after_refund', 'type' => 'checkout.session.async_payment_succeeded',
            'data' => ['object' => [
                'id' => 'cs_refund_first', 'mode' => 'payment', 'customer' => 'cus_annual_test',
                'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'paid',
                'payment_intent' => 'pi_refund_first', 'metadata' => ['annual_payment_id' => $payment->id],
            ]],
        ]));

        expect($payment->fresh()->status)->toBe('refunded');
        expect($this->account->fresh()->hasAppAccess())->toBeFalse();

        foreach (['checkout.session.async_payment_failed', 'checkout.session.expired'] as $eventType) {
            $listener->handle(new WebhookReceived([
                'id' => 'evt_late_'.str_replace('.', '_', $eventType), 'type' => $eventType,
                'data' => ['object' => [
                    'id' => 'cs_refund_first', 'mode' => 'payment', 'customer' => 'cus_annual_test',
                    'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'unpaid',
                    'metadata' => ['annual_payment_id' => $payment->id],
                ]],
            ]));
        }

        $listener->handle(new WebhookReceived([
            'id' => 'evt_replayed_success_after_late_failure', 'type' => 'checkout.session.async_payment_succeeded',
            'data' => ['object' => [
                'id' => 'cs_refund_first', 'mode' => 'payment', 'customer' => 'cus_annual_test',
                'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'paid',
                'metadata' => ['annual_payment_id' => $payment->id],
            ]],
        ]));

        expect($payment->fresh()->status)->toBe('refunded');
        expect($this->account->fresh()->hasAppAccess())->toBeFalse();
    } finally {
        ApiRequestor::setHttpClient($originalClient);
    }
});

test('returning after boleto issuance reopens the hosted voucher without a new charge', function (): void {
    config(['cashier.secret' => 'sk_test_local_only']);
    AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_issued_boleto',
        'amount_cents' => 39000,
        'method' => 'boleto',
    ]);
    $originalClient = ApiRequestor::httpClient();
    $fakeClient = new class implements ClientInterface
    {
        public array $requests = [];

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            $this->requests[] = [$method, $absUrl];

            return [json_encode(str_contains($absUrl, 'payment_intents') ? [
                'id' => 'pi_issued_boleto', 'object' => 'payment_intent',
                'next_action' => ['boleto_display_details' => [
                    'hosted_voucher_url' => 'https://pay.stripe.com/bol_test_voucher',
                ]],
            ] : [
                'id' => 'cs_issued_boleto', 'object' => 'checkout.session',
                'status' => 'complete', 'payment_status' => 'unpaid',
                'payment_intent' => 'pi_issued_boleto',
            ]), 200, ['Request-Id' => 'req_issued_boleto']];
        }
    };

    ApiRequestor::setHttpClient($fakeClient);

    try {
        expect(app(AnnualCheckout::class)->start($this->account, $this->plan, 'boleto'))
            ->toBe('https://pay.stripe.com/bol_test_voucher');
        expect(collect($fakeClient->requests)->pluck(0)->all())->not->toContain('post');
        expect($this->account->fresh()->hasAppAccess())->toBeFalse();
    } finally {
        ApiRequestor::setHttpClient($originalClient);
    }
});

test('annual access ends exactly one year after confirmation and cannot be extended by repeated events', function (): void {
    $payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id, 'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_annual_expiry', 'amount_cents' => 39000,
    ]);
    $session = [
        'id' => 'cs_annual_expiry', 'mode' => 'payment', 'customer' => 'cus_annual_test',
        'currency' => 'brl', 'amount_total' => 39000, 'payment_status' => 'paid',
        'metadata' => ['annual_payment_id' => $payment->id],
    ];

    $checkout = app(AnnualCheckout::class);
    $checkout->fulfill($session, 'checkout.session.completed');
    $expiry = $payment->fresh()->access_ends_at;
    $this->travelTo($expiry->copy()->subSecond());
    expect($this->account->fresh()->hasAppAccess())->toBeTrue();

    $this->travelTo($expiry);
    expect($this->account->fresh()->hasAppAccess())->toBeFalse();
    $checkout->fulfill($session, 'checkout.session.async_payment_succeeded');
    expect($payment->fresh()->access_ends_at->equalTo($expiry))->toBeTrue();
    expect($this->account->fresh()->hasAppAccess())->toBeFalse();
});

test('checkout creates a one-time BRL payment without a trial and reuses the open session', function (string $method): void {
    config(['cashier.secret' => 'sk_test_local_only']);
    $requests = [];
    $originalClient = ApiRequestor::httpClient();
    $fakeClient = new class($requests) implements ClientInterface
    {
        public function __construct(public array &$requests) {}

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            $this->requests[] = [$method, $absUrl, $params];

            return [json_encode([
                'id' => 'cs_test_annual_local', 'object' => 'checkout.session',
                'status' => 'open', 'url' => 'https://checkout.stripe.test/annual',
            ]), 200, ['Request-Id' => 'req_local']];
        }
    };

    ApiRequestor::setHttpClient($fakeClient);

    try {
        $checkout = app(AnnualCheckout::class);
        $checkoutUrl = $checkout->start($this->account, $this->plan, $method);
        expect($checkoutUrl)->toBe('https://checkout.stripe.test/annual');
        expect($this->account->annualPayments()->first()->stripe_checkout_session_id)->toBe('cs_test_annual_local');

        $create = collect($requests)->first(fn (array $request): bool => $request[0] === 'post');
        expect($create[2]['mode'])->toBe('payment');
        expect($create[2]['payment_method_types'])->toBe([$method]);
        expect($create[2]['line_items'][0]['price_data']['currency'])->toBe('brl');
        expect($create[2]['line_items'][0]['price_data']['unit_amount'])->toBe(39000);
        expect($create[2]['line_items'][0]['price_data'])->not->toHaveKey('recurring');
        expect($create[2])->not->toHaveKey('subscription_data');
        expect($create[2]['payment_intent_data']['metadata']['annual_payment_id'])->toBeString();

        $checkout->start($this->account, $this->plan, $method);
        expect(collect($requests)->filter(fn (array $request): bool => $request[0] === 'post')->count())->toBe(1);
    } finally {
        ApiRequestor::setHttpClient($originalClient);
    }
})->with(['pix', 'boleto']);

test('changing payment method expires an open annual checkout before opening another', function (): void {
    config(['cashier.secret' => 'sk_test_local_only']);
    $pending = AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'stripe_checkout_session_id' => 'cs_open_pix',
        'method' => 'pix',
    ]);
    $originalClient = ApiRequestor::httpClient();
    $fakeClient = new class implements ClientInterface
    {
        public array $requests = [];

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            $this->requests[] = [$method, $absUrl, $params];

            if ($method === 'get') {
                $session = ['id' => 'cs_open_pix', 'object' => 'checkout.session', 'status' => 'open'];
            } elseif (str_contains($absUrl, '/expire')) {
                $session = ['id' => 'cs_open_pix', 'object' => 'checkout.session', 'status' => 'expired'];
            } else {
                $session = ['id' => 'cs_new_boleto', 'object' => 'checkout.session', 'status' => 'open', 'url' => 'https://checkout.stripe.test/boleto'];
            }

            return [json_encode($session), 200, ['Request-Id' => 'req_switch_method']];
        }
    };

    ApiRequestor::setHttpClient($fakeClient);

    try {
        expect(app(AnnualCheckout::class)->start($this->account, $this->plan, 'boleto'))
            ->toBe('https://checkout.stripe.test/boleto');
        expect($pending->fresh()->status)->toBe('expired');
        expect($this->account->annualPayments()->where('status', 'pending')->sole()->method)->toBe('boleto');
        expect(collect($fakeClient->requests)->pluck(1)->some(fn (string $url): bool => str_ends_with($url, '/cs_open_pix/expire')))->toBeTrue();
        expect(collect($fakeClient->requests)->last()[2]['payment_method_types'])->toBe(['boleto']);
    } finally {
        ApiRequestor::setHttpClient($originalClient);
    }
});
