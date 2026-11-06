<?php

declare(strict_types=1);

use App\Jobs\Billing\ProcessWooviChargeEvent;
use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Models\User;
use App\Support\Billing\AnnualCheckout;

beforeEach(function (): void {
    $this->account = Account::factory()->create();
    $this->user = User::factory()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $this->user->id]);

    $this->plan = Plan::query()->where('slug', 'querubim')->firstOrFail();
    $this->plan->update(['annual_price_cents' => 39000]);

    $this->payment = AnnualPayment::factory()->create([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'amount_cents' => 39000,
        'provider' => AnnualPayment::PROVIDER_WOOVI,
        'woovi_correlation_id' => 'corr-1',
        'status' => 'pending',
    ]);

    $this->payload = [
        'event' => 'OPENPIX:CHARGE_COMPLETED',
        'charge' => ['correlationID' => 'corr-1', 'status' => 'COMPLETED', 'value' => 39000],
        'pix' => ['endToEndId' => 'E2026010120200101010123abc'],
    ];
});

test('a completed charge settles the annual payment through the checkout', function (): void {
    (new ProcessWooviChargeEvent($this->payload, 'OPENPIX:CHARGE_COMPLETED'))->handle(app(AnnualCheckout::class));

    $payment = $this->payment->fresh();

    expect($payment->status)->toBe('paid')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->access_ends_at)->not->toBeNull()
        ->and($payment->woovi_end_to_end_id)->toBe('E2026010120200101010123abc')
        ->and($this->account->fresh()->plan_id)->toBe($this->plan->id);
});

test('a paid boleto without a pix object settles the annual payment', function (): void {
    $this->payment->update(['method' => 'boleto']);

    (new ProcessWooviChargeEvent([
        'event' => 'OPENPIX:CHARGE_COMPLETED',
        'charge' => [
            'correlationID' => 'corr-1',
            'status' => 'COMPLETED',
            'value' => 39000,
            'paymentMethods' => ['boleto' => ['status' => 'COMPLETED']],
        ],
        'boleto' => ['status' => 'COMPLETED', 'value' => 39000],
    ], 'OPENPIX:CHARGE_COMPLETED'))->handle(app(AnnualCheckout::class));

    expect($this->payment->fresh()->status)->toBe('paid')
        ->and($this->payment->fresh()->woovi_end_to_end_id)->toBeNull();
});

test('a redelivered event is handled only once', function (): void {
    $checkout = Mockery::mock(AnnualCheckout::class);
    $checkout->shouldReceive('fulfillWooviCharge')->once();

    $job = new ProcessWooviChargeEvent($this->payload, 'OPENPIX:CHARGE_COMPLETED');

    $job->handle($checkout);
    $job->handle($checkout);
});

test('a redelivered event still runs when a different status arrives', function (): void {
    $checkout = Mockery::mock(AnnualCheckout::class);
    $checkout->shouldReceive('fulfillWooviCharge')->twice();

    (new ProcessWooviChargeEvent($this->payload, 'OPENPIX:CHARGE_COMPLETED'))->handle($checkout);
    (new ProcessWooviChargeEvent(
        ['charge' => ['correlationID' => 'corr-1', 'status' => 'EXPIRED']],
        'OPENPIX:CHARGE_EXPIRED',
    ))->handle($checkout);
});

test('a failed handling releases the dedupe key so the retry runs again', function (): void {
    $mismatched = new ProcessWooviChargeEvent([
        'event' => 'OPENPIX:CHARGE_COMPLETED',
        'charge' => ['correlationID' => 'corr-1', 'status' => 'COMPLETED', 'value' => 1],
    ], 'OPENPIX:CHARGE_COMPLETED');

    expect(fn () => $mismatched->handle(app(AnnualCheckout::class)))->toThrow(UnexpectedValueException::class);
    expect($this->payment->fresh()->status)->toBe('pending');

    $job = new ProcessWooviChargeEvent($this->payload, 'OPENPIX:CHARGE_COMPLETED');

    $job->handle(app(AnnualCheckout::class));

    expect($this->payment->fresh()->status)->toBe('paid');
});

test('an unknown correlation id is logged and left alone', function (): void {
    $checkout = app(AnnualCheckout::class);

    $unknown = new ProcessWooviChargeEvent(
        ['charge' => ['correlationID' => 'corr-unknown', 'status' => 'COMPLETED']],
        'OPENPIX:CHARGE_COMPLETED',
    );

    $unknown->handle($checkout);

    expect($this->payment->fresh()->status)->toBe('pending');

    // The claim was released, so the same delivery can still settle the payment later.
    $this->payment->update(['woovi_correlation_id' => 'corr-unknown']);

    (new ProcessWooviChargeEvent(
        ['event' => 'OPENPIX:CHARGE_COMPLETED', 'charge' => ['correlationID' => 'corr-unknown', 'status' => 'COMPLETED', 'value' => 39000]],
        'OPENPIX:CHARGE_COMPLETED',
    ))->handle($checkout);

    expect($this->payment->fresh()->status)->toBe('paid');
});

test('a payment created by another provider is never settled from a woovi event', function (): void {
    $checkout = Mockery::mock(AnnualCheckout::class);
    $checkout->shouldNotReceive('fulfillWooviCharge');

    $this->payment->update(['provider' => AnnualPayment::PROVIDER_STRIPE]);

    (new ProcessWooviChargeEvent($this->payload, 'OPENPIX:CHARGE_COMPLETED'))->handle($checkout);

    expect($this->payment->fresh()->status)->toBe('pending');
});

test('an event without a correlation id does nothing', function (): void {
    $checkout = Mockery::mock(AnnualCheckout::class);
    $checkout->shouldNotReceive('fulfillWooviCharge');

    (new ProcessWooviChargeEvent(['charge' => ['status' => 'COMPLETED']], 'OPENPIX:CHARGE_COMPLETED'))
        ->handle($checkout);

    expect($this->payment->fresh()->status)->toBe('pending');
});
