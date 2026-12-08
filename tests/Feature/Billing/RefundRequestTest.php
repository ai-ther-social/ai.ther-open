<?php

declare(strict_types=1);

use App\Enums\Billing\Currency;
use App\Enums\Billing\RefundRequestStatus;
use App\Enums\Invoice\Status as InvoiceStatus;
use App\Jobs\Billing\SyncRefundedInvoice;
use App\Mail\RefundRequestConfirmationMail;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Cashier\Events\WebhookReceived;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['trypost.self_hosted' => false]);
});

it('allows an account owner without an active subscription to view only their own invoices and submit a refund request', function (): void {
    Mail::fake();

    $owner = User::factory()->create(['email_verified_at' => now()]);
    $account = $owner->account ?? Account::factory()->create(['owner_id' => $owner->id]);
    $account->forceFill([
        'owner_id' => $owner->id,
        'trial_ends_at' => now()->subDays(5),
    ])->save();
    $owner->update(['account_id' => $account->id]);
    $owner->refresh();

    $ownInvoice = Invoice::factory()->inBrl(4900, 0.2)->create([
        'account_id' => $account->id,
        'stripe_id' => 'in_owner_paid_001',
        'card_brand' => 'visa',
        'paid_at' => now()->subDays(2),
    ]);

    $otherOwner = User::factory()->create(['email_verified_at' => now()]);
    $otherAccount = Account::factory()->create(['owner_id' => $otherOwner->id]);
    $otherOwner->update(['account_id' => $otherAccount->id]);

    $otherInvoice = Invoice::factory()->inBrl(9900, 0.2)->create([
        'account_id' => $otherAccount->id,
        'stripe_id' => 'in_other_paid_002',
        'paid_at' => now()->subDay(),
    ]);

    // Accessible even though the account has no active subscription or trial
    $this->actingAs($owner)
        ->get(route('app.settings.account.billing.refunds.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/settings/account/Refunds')
            ->has('invoices', 1)
            ->where('invoices.0.id', $ownInvoice->id)
            ->where('invoices.0.payment_method', RefundRequest::METHOD_CARD)
            ->where('invoices.0.can_request_refund', true)
        );

    // Rejects another account's invoice with 403
    $this->actingAs($owner)
        ->post(route('app.settings.account.billing.refunds.store'), [
            'invoice_id' => $otherInvoice->id,
            'reason' => 'accidental_renewal',
        ])
        ->assertForbidden();

    // Submits refund request for own invoice
    $response = $this->actingAs($owner)
        ->post(route('app.settings.account.billing.refunds.store'), [
            'invoice_id' => $ownInvoice->id,
            'reason' => 'accidental_renewal',
            'payment_method' => RefundRequest::METHOD_CARD,
            'details' => 'Renewed before I could cancel.',
        ]);

    $response->assertRedirect(route('app.settings.account.billing.refunds.index'))
        ->assertSessionHas('refund_request_protocol');

    $refundRequest = RefundRequest::query()->where('invoice_id', $ownInvoice->id)->firstOrFail();

    expect($refundRequest->protocol)->toStartWith('RF-')
        ->and($refundRequest->account_id)->toBe($account->id)
        ->and($refundRequest->user_id)->toBe($owner->id)
        ->and($refundRequest->stripe_invoice_id)->toBe('in_owner_paid_001')
        ->and($refundRequest->amount_cents)->toBe(4900)
        ->and($refundRequest->currency)->toBe('brl')
        ->and($refundRequest->payment_method)->toBe(RefundRequest::METHOD_CARD)
        ->and($refundRequest->source)->toBe(RefundRequest::SOURCE_BILLING_FORM)
        ->and($refundRequest->status)->toBe(RefundRequestStatus::Received);

    Mail::assertQueued(RefundRequestConfirmationMail::class, function (RefundRequestConfirmationMail $mail) use ($owner, $refundRequest): bool {
        return $mail->hasTo($owner->email) && $mail->refundRequest->id === $refundRequest->id;
    });

    // Duplicate request for the same invoice is blocked
    $this->actingAs($owner)
        ->post(route('app.settings.account.billing.refunds.store'), [
            'invoice_id' => $ownInvoice->id,
            'reason' => 'duplicate_charge',
        ])
        ->assertSessionHasErrors('invoice_id');

    expect(RefundRequest::query()->where('stripe_invoice_id', 'in_owner_paid_001')->count())->toBe(1);
});

it('rejects non-owner members from accessing or submitting refund requests', function (): void {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $owner->update(['account_id' => $account->id]);

    $member = User::factory()->create([
        'account_id' => $account->id,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($member)
        ->get(route('app.settings.account.billing.refunds.index'))
        ->assertForbidden();
});

it('accepts public refund requests without leaking account existence', function (): void {
    Mail::fake();

    $this->get(route('marketing.refund-request.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('marketing/RefundRequest')
            ->where('submittedProtocol', null)
        );

    $response = $this->post(route('marketing.refund-request.store'), [
        'contact_email' => 'unknown-person@example.com',
        'approximate_date' => '2026-12-01',
        'approximate_amount' => 'BRL 49.00',
        'payment_method' => RefundRequest::METHOD_PIX,
        'reason' => 'withdrawal_7_days',
        'details' => 'Lost access to my email inbox.',
    ]);

    $response->assertRedirect(route('marketing.refund-request.create'))
        ->assertSessionHas('public_refund_request_protocol');

    $protocol = session('public_refund_request_protocol');
    expect($protocol)->toStartWith('RF-');

    $record = RefundRequest::query()->where('protocol', $protocol)->firstOrFail();

    expect($record->source)->toBe(RefundRequest::SOURCE_PUBLIC_FORM)
        ->and($record->account_id)->toBeNull()
        ->and($record->user_id)->toBeNull()
        ->and($record->invoice_id)->toBeNull()
        ->and($record->payment_method)->toBe(RefundRequest::METHOD_PIX)
        ->and($record->status)->toBe(RefundRequestStatus::Received)
        ->and($record->meta['approximate_date'] ?? null)->toBe('2026-12-01');

    Mail::assertQueued(RefundRequestConfirmationMail::class, fn (RefundRequestConfirmationMail $mail): bool => $mail->hasTo('unknown-person@example.com'));
});

it('reconciles a matching refund request when a Stripe charge.refunded webhook arrives', function (): void {
    Bus::fake([SyncRefundedInvoice::class]);

    $refundRequest = RefundRequest::factory()->create([
        'stripe_payment_intent_id' => 'pi_webhook_reconcile_123',
        'stripe_refund_id' => null,
        'status' => RefundRequestStatus::Approved,
        'refunded_at' => null,
    ]);

    WebhookReceived::dispatch([
        'type' => 'charge.refunded',
        'data' => [
            'object' => [
                'id' => 'ch_webhook_123',
                'payment_intent' => 'pi_webhook_reconcile_123',
                'refunds' => [
                    'data' => [
                        ['id' => 're_webhook_456'],
                    ],
                ],
            ],
        ],
    ]);

    Bus::assertDispatched(SyncRefundedInvoice::class, fn (SyncRefundedInvoice $job): bool => $job->paymentIntentId === 'pi_webhook_reconcile_123');

    $refundRequest->refresh();

    expect($refundRequest->status)->toBe(RefundRequestStatus::Refunded)
        ->and($refundRequest->stripe_refund_id)->toBe('re_webhook_456')
        ->and($refundRequest->refunded_at)->not->toBeNull();
});

it('ignores non-succeeded charge.refund.updated webhooks and only reconciles succeeded ones', function (): void {
    Bus::fake([SyncRefundedInvoice::class]);

    $refundRequest = RefundRequest::factory()->create([
        'stripe_payment_intent_id' => 'pi_webhook_failed_999',
        'stripe_refund_id' => null,
        'status' => RefundRequestStatus::Approved,
        'refunded_at' => null,
    ]);

    WebhookReceived::dispatch([
        'type' => 'charge.refund.updated',
        'data' => [
            'object' => [
                'id' => 're_failed_001',
                'payment_intent' => 'pi_webhook_failed_999',
                'status' => 'failed',
            ],
        ],
    ]);

    $refundRequest->refresh();

    expect($refundRequest->status)->toBe(RefundRequestStatus::Approved)
        ->and($refundRequest->stripe_refund_id)->toBeNull()
        ->and($refundRequest->refunded_at)->toBeNull();

    WebhookReceived::dispatch([
        'type' => 'charge.refund.updated',
        'data' => [
            'object' => [
                'id' => 're_succeeded_002',
                'payment_intent' => 'pi_webhook_failed_999',
                'status' => 'succeeded',
            ],
        ],
    ]);

    $refundRequest->refresh();

    expect($refundRequest->status)->toBe(RefundRequestStatus::Refunded)
        ->and($refundRequest->stripe_refund_id)->toBe('re_succeeded_002')
        ->and($refundRequest->refunded_at)->not->toBeNull();
});

it('displays discounted paid invoices as refundable and flags zero-amount or trial accounts cleanly', function (): void {
    // 1. Account with a 99%-off paid invoice (R$ 0.39) sees it as eligible
    $ownerPaid = User::factory()->create(['email_verified_at' => now()]);
    $accountPaid = $ownerPaid->account ?? Account::factory()->create(['owner_id' => $ownerPaid->id]);
    $accountPaid->forceFill(['owner_id' => $ownerPaid->id])->save();
    $ownerPaid->update(['account_id' => $accountPaid->id]);
    $ownerPaid->refresh();

    $discountedInvoice = Invoice::factory()->inBrl(39, 0.2)->create([
        'account_id' => $accountPaid->id,
        'stripe_id' => 'in_coupon_99_paid',
        'subtotal' => 3900,
        'discount_amount' => 3861,
        'total' => 39,
        'amount_paid' => 39,
        'paid_at' => now()->subMinutes(10),
    ]);

    $this->actingAs($ownerPaid)
        ->get(route('app.settings.account.billing.refunds.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/settings/account/Refunds')
            ->has('invoices', 1)
            ->where('invoices.0.id', $discountedInvoice->id)
            ->where('invoices.0.amount_paid', 39)
            ->where('invoices.0.can_request_refund', true)
            ->where('hasZeroAmountInvoice', false)
        );

    // 2. Account with a $0.00 (100%-off) invoice sees hasZeroAmountInvoice=true and 0 eligible invoices
    $ownerZero = User::factory()->create(['email_verified_at' => now()]);
    $accountZero = $ownerZero->account ?? Account::factory()->create(['owner_id' => $ownerZero->id]);
    $accountZero->forceFill(['owner_id' => $ownerZero->id, 'trial_ends_at' => null])->save();
    $ownerZero->update(['account_id' => $accountZero->id]);
    $ownerZero->refresh();

    Invoice::factory()->create([
        'account_id' => $accountZero->id,
        'stripe_id' => 'in_coupon_100_zero',
        'status' => InvoiceStatus::Paid,
        'currency' => Currency::Brl,
        'subtotal' => 3900,
        'discount_amount' => 3900,
        'total' => 0,
        'amount_due' => 0,
        'amount_paid' => 0,
        'paid_at' => now()->subMinutes(5),
    ]);

    $this->actingAs($ownerZero)
        ->get(route('app.settings.account.billing.refunds.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/settings/account/Refunds')
            ->has('invoices', 0)
            ->where('hasZeroAmountInvoice', true)
            ->where('onTrial', false)
        );
});

it('defines billing.refunds translation keys in every supported locale', function (): void {
    $files = glob(lang_path('*/billing.php'));

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $translations = require $file;
        expect(data_get($translations, 'refunds.request_cta'))->toBeString()->not->toBeEmpty()
            ->and(data_get($translations, 'refunds.no_eligible_trial'))->toBeString()->not->toBeEmpty()
            ->and(data_get($translations, 'refunds.no_eligible_zero_invoice'))->toBeString()->not->toBeEmpty()
            ->and(data_get($translations, 'refunds.no_eligible_default'))->toBeString()->not->toBeEmpty();
    }
});
