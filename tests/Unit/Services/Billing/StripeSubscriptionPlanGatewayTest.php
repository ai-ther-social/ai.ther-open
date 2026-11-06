<?php

declare(strict_types=1);

use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\StripeSubscriptionPlanGateway;
use Carbon\CarbonImmutable;
use Stripe\StripeClient;

test('an immediate upgrade delegates to Cashier swap with the target monthly price', function () {
    $targetPlan = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $targetPlan->update(['stripe_monthly_price_id' => 'price_serafim_monthly']);
    $subscription = Mockery::mock(Subscription::class)->makePartial();
    $subscription->shouldReceive('swap')->once()->with('price_serafim_monthly');

    app(StripeSubscriptionPlanGateway::class)->swapNow($subscription, $targetPlan, Interval::Monthly);
});

test('an immediate upgrade on a yearly subscription swaps to the target yearly price', function () {
    $targetPlan = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $targetPlan->update([
        'stripe_monthly_price_id' => 'price_serafim_monthly',
        'stripe_yearly_price_id' => 'price_serafim_yearly',
    ]);
    $subscription = Mockery::mock(Subscription::class)->makePartial();
    $subscription->shouldReceive('swap')->once()->with('price_serafim_yearly');

    app(StripeSubscriptionPlanGateway::class)->swapNow($subscription, $targetPlan, Interval::Yearly);
});

test('an immediate swap fails before touching Stripe when the interval price is missing', function () {
    $targetPlan = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $targetPlan->update([
        'stripe_monthly_price_id' => 'price_serafim_monthly',
        'stripe_yearly_price_id' => null,
    ]);
    $subscription = Mockery::mock(Subscription::class)->makePartial();
    $subscription->shouldNotReceive('swap');

    expect(fn () => app(StripeSubscriptionPlanGateway::class)->swapNow($subscription, $targetPlan, Interval::Yearly))
        ->toThrow(RuntimeException::class, 'Yearly Stripe price is not configured for Serafim.');
});

test('a downgrade creates a schedule that switches price at the current period end', function (
    Interval $interval,
    string $currentPriceId,
    string $targetPriceId,
) {
    $periodStart = CarbonImmutable::parse('2026-09-09 12:00:00 UTC')->getTimestamp();
    $periodEnd = CarbonImmutable::parse('2026-10-09 12:00:00 UTC')->getTimestamp();
    $scheduleService = new class($periodStart, $periodEnd)
    {
        /** @var array<string, mixed> */
        public array $createdWith = [];

        /** @var array<string, mixed> */
        public array $updatedWith = [];

        /** @var array<int, string> */
        public array $released = [];

        public function __construct(private readonly int $periodStart, private readonly int $periodEnd) {}

        /** @param array<string, mixed> $parameters */
        public function create(array $parameters): object
        {
            $this->createdWith = $parameters;

            return (object) [
                'id' => 'sub_sched_downgrade',
                'phases' => collect([(object) [
                    'start_date' => $this->periodStart,
                    'end_date' => $this->periodEnd,
                    'trial_end' => null,
                    'discounts' => [(object) ['id' => 'di_founder']],
                ]]),
            ];
        }

        /** @param array<string, mixed> $parameters */
        public function update(string $scheduleId, array $parameters): object
        {
            $this->updatedWith = ['id' => $scheduleId] + $parameters;

            return (object) ['id' => $scheduleId];
        }

        public function release(string $scheduleId): object
        {
            $this->released[] = $scheduleId;

            return (object) ['id' => $scheduleId];
        }
    };
    $stripeClient = new class($scheduleService) extends StripeClient
    {
        public function __construct(private readonly object $scheduleService) {}

        public function getService($name)
        {
            return $this->scheduleService;
        }
    };
    app()->bind(StripeClient::class, fn (): StripeClient => $stripeClient);

    $currentPlan = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $currentPlan->update([
        'stripe_monthly_price_id' => 'price_serafim_monthly',
        'stripe_yearly_price_id' => 'price_serafim_yearly',
    ]);
    $targetPlan = Plan::query()->where('slug', Slug::Querubim)->firstOrFail();
    $targetPlan->update([
        'stripe_monthly_price_id' => 'price_querubim_monthly',
        'stripe_yearly_price_id' => 'price_querubim_yearly',
    ]);
    $account = Account::factory()->create(['plan_id' => $currentPlan->id]);
    $subscription = $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_existing',
        'stripe_status' => 'active',
        'stripe_price' => $currentPriceId,
        'quantity' => 1,
    ]);

    $change = app(StripeSubscriptionPlanGateway::class)
        ->scheduleAtPeriodEnd($subscription, $currentPlan, $targetPlan, $interval);

    expect($change->stripeScheduleId)->toBe('sub_sched_downgrade')
        ->and($change->effectiveAt->getTimestamp())->toBe($periodEnd)
        ->and($scheduleService->createdWith)->toMatchArray([
            'from_subscription' => 'sub_existing',
            'metadata' => [
                'aither_current_plan' => 'serafim',
                'aither_target_plan' => 'querubim',
            ],
        ])
        ->and($scheduleService->updatedWith['id'])->toBe('sub_sched_downgrade')
        ->and($scheduleService->updatedWith['end_behavior'])->toBe('release')
        ->and($scheduleService->updatedWith['phases'][0])->toMatchArray([
            'items' => [['price' => $currentPriceId, 'quantity' => 1]],
            'start_date' => $periodStart,
            'end_date' => $periodEnd,
            'proration_behavior' => 'none',
            'discounts' => [['discount' => 'di_founder']],
        ])
        ->and($scheduleService->updatedWith['phases'][1])->toMatchArray([
            'items' => [['price' => $targetPriceId, 'quantity' => 1]],
            'start_date' => $periodEnd,
            'iterations' => 1,
            'proration_behavior' => 'none',
            'discounts' => [['discount' => 'di_founder']],
        ])
        ->and($scheduleService->released)->toBe([]);

    app(StripeSubscriptionPlanGateway::class)
        ->cancelScheduledChange($subscription, 'sub_sched_downgrade');

    expect($scheduleService->released)->toBe(['sub_sched_downgrade']);
})->with([
    'monthly' => [Interval::Monthly, 'price_serafim_monthly', 'price_querubim_monthly'],
    'yearly' => [Interval::Yearly, 'price_serafim_yearly', 'price_querubim_yearly'],
]);
