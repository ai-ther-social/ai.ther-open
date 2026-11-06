<?php

declare(strict_types=1);

use App\Actions\Billing\StartGenericTrial;
use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\Plan\Slug;
use App\Enums\PostHog\CheckoutEvent;
use App\Enums\PostHog\WelcomeEvent;
use App\Enums\SocialAccount\Platform as SocialPlatform;
use App\Enums\SocialAccount\Status;
use App\Enums\User\Goal;
use App\Enums\User\Locale;
use App\Enums\User\Persona;
use App\Enums\User\PreviousSoftware;
use App\Enums\User\ReferralSource;
use App\Enums\Workspace\ContentLanguage;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Jobs\PostHog\SendEvent;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Services\PostHogService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['services.posthog.optional_enabled' => true]);
    config(['trypost.self_hosted' => false]);
    $this->user = User::factory()->create();
    // Welcome runs after Checkout, so the default owner already pays.
    subscribeAccount($this->user->account);
});

test('welcome redirects verified owners without app access to checkout', function () {
    withoutAppAccess($this->user);

    // No plan picked yet: pricing is the entry point, never Welcome.
    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route('marketing.pricing'));
});

test('welcome sends a picked plan straight to checkout', function () {
    withoutAppAccess($this->user);

    $this->withSession(['selected_plan_slug' => Slug::Querubim->value])
        ->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route('app.subscribe', ['plan' => Slug::Querubim->value]));
});

test('welcome carries a previously selected annual interval to checkout', function () {
    withoutAppAccess($this->user);

    $this->withSession(['selected_billing_interval' => 'yearly'])
        ->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route('marketing.pricing', ['interval' => 'yearly']));
});

test('welcome redirects unverified owners to email verification', function () {
    withoutAppAccess($this->user);
    $this->user->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route('verification.notice'));
});

test('welcome sends a paying owner to the first unanswered question', function (array $answers, string $routeName) {
    $this->user->update($answers);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route($routeName));
})->with([
    'nothing answered' => [[], 'app.welcome.persona'],
    'persona answered' => [['persona' => Persona::Agency->value], 'app.welcome.goals'],
    'goals answered' => [['persona' => Persona::Agency->value, 'goals' => [Goal::SaveTime->value]], 'app.welcome.software'],
    'software answered' => [[
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::Buffer->value,
    ], 'app.welcome.referral-source'],
]);

test('welcome sends owners who answered every question to their open onboarding', function () {
    config(['trypost.billing.require_card_for_trial' => false]);
    withoutAppAccess($this->user);
    completeWelcomeThroughSoftware($this->user);
    $this->user->update(['referral_source' => ReferralSource::Google->value]);

    $this->user->account->forceFill([
        'trial_ends_at' => now()->addDays(8),
    ])->save();

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route('app.onboarding'));
});

test('welcome sends owners with finished onboarding to the calendar', function () {
    completeWelcomeThroughSoftware($this->user);
    $this->user->update(['referral_source' => ReferralSource::Google->value]);
    $this->user->account->forceFill([
        'onboarding_completed_at' => now(),
    ])->save();

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome'))
        ->assertRedirect(route('app.calendar'));
});

test('persona renders for a paying owner', function () {
    $this->actingAs($this->user)
        ->get(route('app.welcome.persona'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/Persona', false)
            ->has('personas', count(Persona::cases()))
        );
});

test('persona requires a valid selection', function (array $payload) {
    $this->actingAs($this->user)
        ->post(route('app.welcome.persona.store'), $payload)
        ->assertSessionHasErrors('persona');

    expect($this->user->fresh()->persona)->toBeNull();
})->with([
    'missing' => [[]],
    'invalid' => [['persona' => 'not-a-persona']],
]);

test('persona store saves the selection mirrors it to PostHog and advances to goals', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();

    $this->actingAs($this->user)
        ->post(route('app.welcome.persona.store'), ['persona' => Persona::Agency->value])
        ->assertRedirect(route('app.welcome.goals'));

    expect($this->user->fresh()->persona)->toBe(Persona::Agency);
    Bus::assertDispatched(SendEvent::class, fn (SendEvent $event): bool => $event->method === 'capture'
        && data_get($event->payload, 'distinctId') === $this->user->id
        && data_get($event->payload, 'event') === WelcomeEvent::Persona->value
        && data_get($event->payload, 'properties.persona') === Persona::Agency->value);
});

test('goals redirects to persona until a persona is selected', function () {
    $this->actingAs($this->user)
        ->get(route('app.welcome.goals'))
        ->assertRedirect(route('app.welcome.persona'));
});

test('goals renders after a persona is selected', function () {
    $this->user->update(['persona' => Persona::Agency->value]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.goals'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/Goals', false)
            ->has('goals', count(Goal::cases()))
        );
});

test('goals requires at least one valid goal', function (array $goals, string $error) {
    $this->user->update(['persona' => Persona::Agency->value]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.goals.store'), ['goals' => $goals])
        ->assertSessionHasErrors($error);

    expect($this->user->fresh()->goals)->toBeNull();
})->with([
    'empty' => [[], 'goals'],
    'invalid' => [['not-a-goal'], 'goals.0'],
]);

test('goals store saves choices mirrors them to PostHog and advances to software', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    $this->user->update(['persona' => Persona::Creator->value]);

    $goals = [Goal::UseMcp->value, Goal::SaveTime->value];

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.goals.store'), ['goals' => $goals])
        ->assertRedirect(route('app.welcome.software'));

    expect($this->user->fresh()->goals)->toBe($goals);
    Bus::assertDispatched(SendEvent::class, fn (SendEvent $event): bool => $event->method === 'capture'
        && data_get($event->payload, 'event') === WelcomeEvent::Goals->value
        && data_get($event->payload, 'properties.goals') === $goals);
});

test('software redirects to goals until a goal is selected', function () {
    $this->user->update(['persona' => Persona::Agency->value]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.software'))
        ->assertRedirect(route('app.welcome.goals'));
});

test('software renders after goals are selected', function () {
    completeWelcomeThroughGoals($this->user);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.software'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/Software', false)
            ->has('software', count(PreviousSoftware::cases()))
            ->where('software.0', ['value' => 'buffer', 'name' => 'Buffer'])
            ->where('software.10', ['value' => 'none', 'name' => null])
            ->where('selected', null)
        );
});

test('software requires a valid selection', function (array $payload) {
    completeWelcomeThroughGoals($this->user);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.software.store'), $payload)
        ->assertSessionHasErrors('previous_software');

    expect($this->user->fresh()->previous_software)->toBeNull();
})->with([
    'missing' => [[]],
    'invalid' => [['previous_software' => 'not-a-tool']],
]);

test('software store saves the selection, mirrors it to PostHog and advances to the referral step', function (PreviousSoftware $software) {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    completeWelcomeThroughGoals($this->user);
    $this->mock(StartSubscriptionCheckout::class)->shouldNotReceive('redirect');

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.software.store'), ['previous_software' => $software->value])
        ->assertRedirect(route('app.welcome.referral-source'));

    expect($this->user->fresh()->previous_software)->toBe($software);
    Bus::assertDispatched(SendEvent::class, fn (SendEvent $event): bool => $event->method === 'identify'
        && data_get($event->payload, 'properties.previous_software') === $software->value);
    Bus::assertDispatched(SendEvent::class, fn (SendEvent $event): bool => $event->method === 'capture'
        && data_get($event->payload, 'event') === WelcomeEvent::Software->value
        && data_get($event->payload, 'properties.previous_software') === $software->value);
})->with([
    'a competitor' => [PreviousSoftware::Metricool],
    'no tool yet' => [PreviousSoftware::None],
]);

test('the retired plan step sends an owner without access to checkout', function (array $session, array $query, string $routeName, array $expected) {
    withoutAppAccess($this->user);

    $this->withSession($session)
        ->actingAs($this->user->fresh())
        ->get(route('app.welcome.plan', $query))
        ->assertRedirect(route($routeName, $expected));

    $this->withSession($session)
        ->actingAs($this->user->fresh())
        ->post(route('app.welcome.plan.store', $query))
        ->assertRedirect(route($routeName, $expected));
})->with([
    'no plan picked' => [[], [], 'marketing.pricing', []],
    'plan picked on pricing' => [['selected_plan_slug' => Slug::Querubim->value], [], 'app.subscribe', ['plan' => Slug::Querubim->value]],
    'plan asked for in the query string' => [[], ['plan' => Slug::Serafim->value], 'app.subscribe', ['plan' => Slug::Serafim->value]],
]);

test('the retired plan step sends a paying owner back to Welcome', function () {
    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.plan'))
        ->assertRedirect(route('app.welcome'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.plan.store'))
        ->assertRedirect(route('app.welcome'));
});

test('a welcome step stores a locale change and stays on the page', function () {
    completeWelcomeThroughGoals($this->user);

    $this->actingAs($this->user->fresh())
        ->from(route('app.welcome.software'))
        ->put(route('app.profile.language'), ['locale' => 'pt-BR'])
        ->assertRedirect(route('app.welcome.software'))
        ->assertPlainCookie('locale', 'pt-BR');

    expect($this->user->fresh()->locale)->toBe(Locale::PortugueseBrazil);
});

test('completed welcome steps remain reachable when going back', function () {
    attachCurrentWorkspace($this->user);
    $this->user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::Buffer->value,
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.persona'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('welcome/Persona', false));

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.goals'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('welcome/Goals', false));

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.software'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('welcome/Software', false)->where('selected', PreviousSoftware::Buffer->value));

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.referral-source'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('welcome/ReferralSource', false));
});

test('referral source redirects through incomplete prior steps', function (array $attributes, string $routeName) {
    $this->user->update($attributes);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.referral-source'))
        ->assertRedirect(route($routeName));
})->with([
    'missing persona' => [[], 'app.welcome.persona'],
    'missing goals' => [['persona' => Persona::Agency->value], 'app.welcome.goals'],
    'only removed goals' => [
        [
            'persona' => Persona::Agency->value,
            'goals' => ['team_collaboration', 'automate_api', 'track_performance'],
        ],
        'app.welcome.goals',
    ],
]);

test('referral source allows users who still have at least one current goal', function () {
    $this->user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value, 'team_collaboration'],
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.referral-source'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('welcome/ReferralSource', false));
});

test('referral source renders after prior steps are complete', function () {
    $this->user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.referral-source'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/ReferralSource', false)
            ->has('sources', count(ReferralSource::cases()))
            ->where('sources', fn ($sources): bool => collect($sources)->contains(ReferralSource::GitHub->value)
                && collect($sources)->contains(ReferralSource::Threads->value)
                && collect($sources)->contains(ReferralSource::HackerNews->value)
                && collect($sources)->contains(ReferralSource::Directories->value)
                && collect($sources)->contains(ReferralSource::Founder->value))
            ->missing('plan')
        );
});

test('referral source requires a valid selection', function (array $payload) {
    $this->user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
    ]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.referral-source.store'), $payload)
        ->assertSessionHasErrors('referral_source');

    expect($this->user->fresh()->referral_source)->toBeNull();
})->with([
    'missing' => [[]],
    'invalid' => [['referral_source' => 'not-a-source']],
]);

test('legacy welcome steps capture profiling events without starting another checkout', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    $workspace = attachCurrentWorkspace($this->user);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.persona.store'), ['persona' => Persona::Agency->value])
        ->assertRedirect(route('app.welcome.goals'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.goals.store'), ['goals' => [Goal::SaveTime->value]])
        ->assertRedirect(route('app.welcome.software'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.referral-source.store'), [
            'referral_source' => ReferralSource::ProductHunt->value,
        ])
        ->assertRedirect(route('app.welcome.connect'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertRedirect(route('app.onboarding'));

    $funnel = array_values(array_diff(WelcomeEvent::funnel(), [CheckoutEvent::Started->value]));

    $captured = collect(Bus::dispatched(SendEvent::class))
        ->filter(fn (SendEvent $event): bool => $event->method === 'capture')
        ->map(fn (SendEvent $event): string => (string) data_get($event->payload, 'event'))
        ->filter(fn (string $event): bool => in_array($event, $funnel, true))
        ->values()
        ->all();

    expect($captured)->toBe($funnel);

    Bus::assertNotDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === CheckoutEvent::Started->value,
    );
});

test('referral source store saves the source mirrors it to PostHog and advances to connect', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    $this->user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
    ]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.referral-source.store'), [
            'referral_source' => ReferralSource::ProductHunt->value,
        ])
        ->assertRedirect(route('app.welcome.connect'));

    expect($this->user->fresh()->referral_source)->toBe(ReferralSource::ProductHunt);
    Bus::assertDispatched(SendEvent::class, fn (SendEvent $event): bool => $event->method === 'capture'
        && data_get($event->payload, 'event') === WelcomeEvent::Referral->value
        && data_get($event->payload, 'properties.referral_source') === ReferralSource::ProductHunt->value);
    Bus::assertNotDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === CheckoutEvent::Started->value,
    );
});

test('connect redirects through incomplete prior steps', function (array $attributes, string $routeName, string $method, bool $withWorkspace) {
    $this->user->update($attributes);

    if ($withWorkspace) {
        attachCurrentWorkspace($this->user);
    }

    $this->actingAs($this->user->fresh());

    $response = $method === 'get'
        ? $this->get(route('app.welcome.connect'))
        : $this->post(route('app.welcome.connect.store'));

    $response->assertRedirect(route($routeName));
})->with([
    'get missing persona' => [[], 'app.welcome.persona', 'get'],
    'get missing goals' => [['persona' => Persona::Agency->value], 'app.welcome.goals', 'get'],
    'get missing referral' => [
        [
            'persona' => Persona::Agency->value,
            'goals' => [Goal::SaveTime->value],
        ],
        'app.welcome.referral-source',
        'get',
    ],
    'post missing persona' => [[], 'app.welcome.persona', 'post'],
    'post missing goals' => [['persona' => Persona::Agency->value], 'app.welcome.goals', 'post'],
    'post missing referral' => [
        [
            'persona' => Persona::Agency->value,
            'goals' => [Goal::SaveTime->value],
        ],
        'app.welcome.referral-source',
        'post',
    ],
    'get only removed goals' => [
        [
            'persona' => Persona::Agency->value,
            'goals' => ['team_collaboration', 'automate_api', 'track_performance'],
            'referral_source' => ReferralSource::Google->value,
        ],
        'app.welcome.goals',
        'get',
    ],
    'post only removed goals' => [
        [
            'persona' => Persona::Agency->value,
            'goals' => ['team_collaboration', 'automate_api', 'track_performance'],
            'referral_source' => ReferralSource::Google->value,
        ],
        'app.welcome.goals',
        'post',
    ],
])->with([
    'without workspace' => [false],
    'with empty workspace' => [true],
]);

test('connect returns 404 when prior steps are complete but the user has no workspace', function () {
    completeWelcomeThroughReferral($this->user);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.connect'))
        ->assertNotFound();

    $this->actingAs($this->user->fresh())
        ->from(route('app.welcome.connect'))
        ->post(route('app.welcome.connect.store'))
        ->assertNotFound();
});

test('connect renders the network grid when the workspace has no accounts', function () {
    completeWelcomeThroughReferral($this->user);
    attachCurrentWorkspace($this->user);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.connect'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/Connect', false)
            ->has('platforms', count(SocialPlatform::connectionSetupOptions()))
            ->where('accounts', [])
        );
});

test('connect renders connected accounts for the current workspace', function () {
    completeWelcomeThroughReferral($this->user);
    $workspace = attachCurrentWorkspace($this->user);
    $account = SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.connect'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/Connect', false)
            ->has('platforms', count(SocialPlatform::connectionSetupOptions()))
            ->has('accounts', 1)
            ->where('accounts.0.id', $account->id)
            ->where('accounts.0.platform', SocialPlatform::LinkedIn->value)
            ->where('accounts.0.status', Status::Connected->value)
        );
});

test('connect copy exists in every locale', function (string $locale) {
    expect(__('welcome.connect.title', [], $locale))->not->toBe('welcome.connect.title')
        ->and(__('welcome.connect.description', [], $locale))->not->toBe('welcome.connect.description')
        ->and(__('welcome.connect.required', [], $locale))->not->toBe('welcome.connect.required');
})->with(ContentLanguage::values());

test('connect store requires a connected social account', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    completeWelcomeThroughReferral($this->user);
    attachCurrentWorkspace($this->user);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertSessionHasErrors('connect');

    Bus::assertNotDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === WelcomeEvent::Connect->value,
    );
    Bus::assertNotDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === CheckoutEvent::Started->value,
    );
});

test('connect store rejects disconnected or expired social accounts', function () {
    completeWelcomeThroughReferral($this->user);
    $workspace = attachCurrentWorkspace($this->user);
    SocialAccount::factory()->linkedin()->disconnected()->create(['workspace_id' => $workspace->id]);
    SocialAccount::factory()->x()->tokenExpired()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertSessionHasErrors('connect');
});

test('connect store ignores social accounts on another workspace', function () {
    completeWelcomeThroughReferral($this->user);
    attachCurrentWorkspace($this->user);

    $otherWorkspace = Workspace::factory()->create([
        'account_id' => $this->user->account_id,
        'user_id' => $this->user->id,
    ]);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $otherWorkspace->id]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertSessionHasErrors('connect');
});

test('connect store advances to onboarding when a social account is connected', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    completeWelcomeThroughReferral($this->user);
    $workspace = attachCurrentWorkspace($this->user);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertRedirect(route('app.onboarding'));

    Bus::assertDispatched(SendEvent::class, fn (SendEvent $event): bool => $event->method === 'capture'
        && data_get($event->payload, 'event') === WelcomeEvent::Connect->value
        && data_get($event->payload, 'properties.platforms') === [SocialPlatform::LinkedIn->value]);
});

test('connect store never captures checkout started because checkout precedes onboarding', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    completeWelcomeThroughReferral($this->user);
    $workspace = attachCurrentWorkspace($this->user);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertRedirect(route('app.onboarding'));

    Bus::assertNotDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === CheckoutEvent::Started->value,
    );
});

test('connect store still advances to onboarding when posthog capture fails', function () {
    Exceptions::fake();
    completeWelcomeThroughReferral($this->user);
    $workspace = attachCurrentWorkspace($this->user);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);

    $this->mock(PostHogService::class)
        ->shouldReceive('capture')
        ->andThrow(new RuntimeException('PostHog is down.'));

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertRedirect(route('app.onboarding'));

    Exceptions::assertReported(RuntimeException::class);
});

test('welcome steps send owners without app access to checkout', function (string $routeName, string $method, array $payload = []) {
    withoutAppAccess($this->user);
    completeWelcomeThroughReferral($this->user);
    attachCurrentWorkspace($this->user);

    $this->actingAs($this->user->fresh());

    $response = $method === 'get'
        ? $this->get(route($routeName))
        : $this->post(route($routeName), $payload);

    $response->assertRedirect(route('marketing.pricing'));
})->with([
    'persona' => ['app.welcome.persona', 'get'],
    'persona store' => ['app.welcome.persona.store', 'post', ['persona' => Persona::Agency->value]],
    'goals' => ['app.welcome.goals', 'get'],
    'goals store' => ['app.welcome.goals.store', 'post', ['goals' => [Goal::SaveTime->value]]],
    'software' => ['app.welcome.software', 'get'],
    'software store' => ['app.welcome.software.store', 'post', ['previous_software' => PreviousSoftware::Buffer->value]],
    'referral source' => ['app.welcome.referral-source', 'get'],
    'referral source store' => ['app.welcome.referral-source.store', 'post', ['referral_source' => ReferralSource::Google->value]],
    'connect' => ['app.welcome.connect', 'get'],
    'connect store' => ['app.welcome.connect.store', 'post'],
]);

test('welcome steps send an owner whose grace expired to billing', function () {
    withoutAppAccess($this->user);
    $this->user->account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_past_due',
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_123',
    ]);
    $this->user->account->forceFill(['payment_grace_ends_at' => now()->subDay()])->save();

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.persona'))
        ->assertRedirect(route('app.billing.index'));
});

test('welcome steps redirect to calendar in self hosted mode', function (string $routeName, string $method, array $payload = []) {
    config(['trypost.self_hosted' => true]);

    $this->actingAs($this->user);

    $response = $method === 'get'
        ? $this->get(route($routeName))
        : $this->post(route($routeName), $payload);

    $response->assertRedirect(route('app.calendar'));
})->with([
    'persona' => ['app.welcome.persona', 'get'],
    'persona store' => ['app.welcome.persona.store', 'post', ['persona' => Persona::Agency->value]],
    'goals' => ['app.welcome.goals', 'get'],
    'goals store' => ['app.welcome.goals.store', 'post', ['goals' => [Goal::SaveTime->value]]],
    'referral source' => ['app.welcome.referral-source', 'get'],
    'referral source store' => ['app.welcome.referral-source.store', 'post', ['referral_source' => ReferralSource::Google->value]],
    'connect' => ['app.welcome.connect', 'get'],
    'connect store' => ['app.welcome.connect.store', 'post'],
]);

test('old onboarding icp routes are not registered', function (string $routeName) {
    expect(Route::has($routeName))->toBeFalse();
})->with([
    // `app.onboarding` is reused for the post-subscription activation checklist.
    'store' => 'app.onboarding.store',
    'goals' => 'app.onboarding.goals',
    'goals store' => 'app.onboarding.goals.store',
    'connect' => 'app.onboarding.connect',
    'welcome mcp' => 'app.welcome.mcp',
    'welcome mcp connect click' => 'app.welcome.mcp.connect-click',
    'welcome mcp skip' => 'app.welcome.mcp.skip',
    'checkout' => 'app.onboarding.checkout',
]);

test('members without access cannot enter the welcome flow', function (bool $withWorkspace) {
    withoutAppAccess($this->user);
    $member = User::factory()->create(['account_id' => $this->user->account_id]);
    completeWelcomeThroughGoals($member);

    if ($withWorkspace) {
        attachCurrentWorkspace($member);
    }

    $this->actingAs($member->fresh())
        ->post(route('app.welcome.software.store'), ['previous_software' => PreviousSoftware::Buffer->value])
        ->assertRedirect(route('app.welcome.subscription-required'));
})->with([
    'without workspace' => [false],
    'with empty workspace' => [true],
]);

test('connect store sends an owner without access to checkout instead of validating', function () {
    withoutAppAccess($this->user);
    completeWelcomeThroughReferral($this->user);
    attachCurrentWorkspace($this->user);

    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('marketing.pricing'));
});

test('members without app access are held on the subscription required screen', function (string $routeName, string $method, array $payload = []) {
    withoutAppAccess($this->user);
    $member = User::factory()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($member->fresh());

    $response = $method === 'get'
        ? $this->get(route($routeName))
        : $this->post(route($routeName), $payload);

    $response->assertRedirect(route('app.welcome.subscription-required'));
})->with([
    'persona' => ['app.welcome.persona', 'get'],
    'persona store' => ['app.welcome.persona.store', 'post', ['persona' => Persona::Agency->value]],
    'goals' => ['app.welcome.goals', 'get'],
    'goals store' => ['app.welcome.goals.store', 'post', ['goals' => [Goal::SaveTime->value]]],
    'referral source' => ['app.welcome.referral-source', 'get'],
    'referral source store' => ['app.welcome.referral-source.store', 'post', ['referral_source' => ReferralSource::Google->value]],
    'connect' => ['app.welcome.connect', 'get'],
    'connect store' => ['app.welcome.connect.store', 'post'],
]);

test('subscription required screen renders for members without app access', function () {
    withoutAppAccess($this->user);
    $member = User::factory()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($member->fresh())
        ->get(route('app.welcome.subscription-required'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome/SubscriptionRequired', false)
            ->where('ownerName', $this->user->name)
        );
});

test('subscription required screen sends owners without access to checkout', function () {
    withoutAppAccess($this->user);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.subscription-required'))
        ->assertRedirect(route('marketing.pricing'));
});

test('subscription required screen sends subscribed users to the calendar', function () {
    subscribeAccount($this->user->account);

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.subscription-required'))
        ->assertRedirect(route('app.calendar'));
});

test('subscription required screen sends members with app access to the calendar', function () {
    ['owner' => $owner, 'member' => $member] = strandedMemberOnSharedAccount();
    subscribeAccount($owner->account);

    $this->actingAs($member)
        ->get(route('app.welcome.subscription-required'))
        ->assertRedirect(route('app.calendar'));
});

test('subscription required screen redirects to calendar in self hosted mode', function () {
    config(['trypost.self_hosted' => true]);

    $member = User::factory()->create(['account_id' => $this->user->account_id]);

    $this->actingAs($member->fresh())
        ->get(route('app.welcome.subscription-required'))
        ->assertRedirect(route('app.calendar'));
});

test('welcome sends members with app access to the calendar', function () {
    ['owner' => $owner, 'member' => $member] = strandedMemberOnSharedAccount();
    subscribeAccount($owner->account);

    $this->actingAs($member)
        ->get(route('app.welcome.persona'))
        ->assertRedirect(route('app.calendar'));
});

test('connect store does not depend on plan price configuration', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    completeWelcomeThroughReferral($this->user);
    $workspace = attachCurrentWorkspace($this->user);
    SocialAccount::factory()->linkedin()->create(['workspace_id' => $workspace->id]);
    $this->actingAs($this->user->fresh())
        ->post(route('app.welcome.connect.store'))
        ->assertRedirect(route('app.onboarding'));

    Bus::assertDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === WelcomeEvent::Connect->value,
    );
    Bus::assertNotDispatched(
        SendEvent::class,
        fn (SendEvent $event): bool => data_get($event->payload, 'event') === CheckoutEvent::Started->value,
    );
});

function completeWelcomeThroughGoals(User $user): void
{
    $user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
    ]);
}

function completeWelcomeThroughReferral(User $user): void
{
    completeWelcomeThroughGoals($user);
    $user->update(['referral_source' => ReferralSource::Google->value]);
}

function completeWelcomeThroughSoftware(User $user): void
{
    completeWelcomeThroughGoals($user);
    $user->update(['previous_software' => PreviousSoftware::Buffer->value]);
}

/**
 * The default owner pays (Welcome runs after Checkout); this takes that away.
 */
function withoutAppAccess(User $user): void
{
    $user->account->subscriptions()->delete();
    $user->account->forceFill(['trial_ends_at' => null])->save();
}

function attachCurrentWorkspace(User $user): Workspace
{
    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    return $workspace;
}

test('a second submit does not start the trial without a card again', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test']);
    Bus::fake();
    withoutAppAccess($this->user);
    completeWelcomeThroughSoftware($this->user);
    $socials = Plan::where('slug', Slug::Anjo)->firstOrFail();
    $socials->update(['stripe_monthly_price_id' => 'price_socials_monthly']);
    $offer = Offer::factory()->trial(7)->withoutCard()->create(['slug' => 'ft7dnc']);
    $this->user->account->offers()->attach($offer, ['claimed_at' => now()]);

    StartGenericTrial::execute($this->user->fresh(), $socials, $offer);
    StartGenericTrial::execute($this->user->fresh(), $socials, $offer);

    Bus::assertDispatchedTimes(CaptureAccountEvent::class, 1);
});

test('when a trial without a card ends the owner loses access and is back at checkout', function () {
    withoutAppAccess($this->user);
    completeWelcomeThroughSoftware($this->user);
    $socials = Plan::where('slug', Slug::Anjo)->firstOrFail();
    $offer = Offer::factory()->trial(7)->withoutCard()->create();
    $this->user->account->offers()->attach($offer, ['claimed_at' => now()]);
    StartGenericTrial::execute($this->user->fresh(), $socials, $offer);

    $this->travel(8)->days();

    expect($this->user->account->fresh()->hasAppAccess())->toBeFalse();

    $this->actingAs($this->user->fresh())
        ->get(route('app.welcome.persona'))
        ->assertRedirect(route('marketing.pricing'));
});
