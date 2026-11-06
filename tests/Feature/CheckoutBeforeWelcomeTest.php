<?php

declare(strict_types=1);

use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Checkout first, Welcome after: whatever state an account is in, signing in
 * (Google or e-mail) settles in at most three redirects and never bounces
 * between `subscribe` and Welcome. `hasAppAccess()` is the single switch:
 * without access the gate only points at `subscribe`/pricing, with access
 * `subscribe` only points at Welcome.
 */
const STRIPE_CHECKOUT_URL = 'https://checkout.stripe.test/session';

beforeEach(function () {
    config([
        'trypost.self_hosted' => false,
        'trypost.google_auth_enabled' => true,
        'services.google-auth.client_id' => 'test-client-id',
        'services.google-auth.client_secret' => 'test-client-secret',
        'services.google-auth.redirect' => 'https://ai.ther.test/auth/google/callback',
    ]);

    Plan::where('slug', Slug::Querubim)->update(['stripe_monthly_price_id' => 'price_querubim_monthly']);

    $this->mock(StartSubscriptionCheckout::class)
        ->shouldReceive('redirect')
        ->andReturn(redirect(STRIPE_CHECKOUT_URL));
});

/**
 * An owner with a workspace, an account that is not new to the product (no
 * Welcome answers, like every customer from before Welcome existed), in one
 * of the four states.
 */
function ownerInState(string $state): User
{
    $user = User::factory()->create(['email' => "{$state}@example.com", 'persona' => null]);
    $workspace = Workspace::factory()->create(['account_id' => $user->account_id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    $user->account->forceFill(['onboarding_completed_at' => now()])->save();

    if (in_array($state, ['trialing', 'active'], true)) {
        $user->account->subscriptions()->create([
            'type' => Account::SUBSCRIPTION_NAME,
            'stripe_id' => "sub_{$state}",
            'stripe_status' => $state,
            'stripe_price' => 'price_querubim_monthly',
            'trial_ends_at' => $state === 'trialing' ? now()->addDays(7) : null,
        ]);
    }

    return $user->fresh();
}

/**
 * Follows the app's own redirects from a first response and returns every
 * URL it went through. Stops at Stripe, at pricing (marketing, outside the
 * app gate) or at the first page that renders.
 *
 * @return list<string>
 */
function followAppRedirects(TestResponse $response, int $maxRedirects = 3): array
{
    $visited = [];
    $redirects = 0;

    while ($response->isRedirect()) {
        $location = (string) $response->headers->get('Location');
        $visited[] = $location;
        $redirects++;

        expect($redirects)->toBeLessThanOrEqual($maxRedirects, 'More than '.$maxRedirects.' redirects: '.implode(' → ', $visited));
        expect(array_count_values($visited)[$location])->toBe(1, 'Redirect loop: '.implode(' → ', $visited));

        if ($location === STRIPE_CHECKOUT_URL || str_starts_with($location, route('marketing.pricing'))) {
            break;
        }

        $response = test()->get($location);
    }

    if (! $response->isRedirect()) {
        $response->assertOk();
    }

    return $visited;
}

/**
 * How many times the chain switches between the `subscribe` side and the
 * Welcome side. One switch is a hand-off; two would be the ping-pong.
 *
 * @param  list<string>  $urls
 */
function subscribeWelcomeSwitches(array $urls): int
{
    $sides = array_values(array_filter(array_map(function (string $url): ?string {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return match (true) {
            str_starts_with($path, '/app/subscribe') => 'subscribe',
            str_starts_with($path, '/app/welcome') => 'welcome',
            default => null,
        };
    }, $urls)));

    $switches = 0;

    foreach ($sides as $i => $side) {
        if ($i > 0 && $side !== $sides[$i - 1]) {
            $switches++;
        }
    }

    return $switches;
}

function signInWithGoogle(User $user): TestResponse
{
    $socialiteUser = new SocialiteUser;
    $socialiteUser->map(['id' => 'google-'.$user->id, 'name' => $user->name, 'email' => $user->email]);

    Socialite::shouldReceive('driver')->with('google-auth')->andReturn($driver = Mockery::mock());
    $driver->shouldReceive('user')->andReturn($socialiteUser);

    return test()->get(route('auth.google.callback'));
}

function signInWithEmail(User $user): TestResponse
{
    return test()->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);
}

dataset('login paths', ['google', 'e-mail']);

test('signing in settles in at most three redirects without bouncing between subscribe and welcome', function (string $state, array $session, Closure $expectEnd, string $loginPath) {
    $user = ownerInState($state);

    $this->withSession($session);

    $chain = followAppRedirects($loginPath === 'google' ? signInWithGoogle($user) : signInWithEmail($user));

    expect(subscribeWelcomeSwitches($chain))->toBe(0, implode(' → ', $chain));
    $expectEnd($chain, $user);
})->with([
    'no plan, no subscription: pricing' => ['none', [], function (array $chain): void {
        expect(end($chain))->toStartWith(route('marketing.pricing'))
            ->and(implode(' ', $chain))->not->toContain('/app/welcome');
    }],
    'plan picked, no subscription: Stripe Checkout for that plan' => ['plan', ['selected_plan_slug' => Slug::Querubim->value], function (array $chain): void {
        expect($chain)->toContain(route('app.subscribe', ['plan' => Slug::Querubim->value]))
            ->and(end($chain))->toBe(STRIPE_CHECKOUT_URL)
            ->and(implode(' ', $chain))->not->toContain('/app/welcome');
    }],
    'trialing: straight into the app, not the questionnaire' => ['trialing', [], function (array $chain): void {
        expect(implode(' ', $chain))->not->toContain('/app/welcome')
            ->not->toContain('/app/subscribe')
            ->not->toContain('/pricing');
    }],
    'active: straight into the app, not the questionnaire' => ['active', [], function (array $chain): void {
        expect(implode(' ', $chain))->not->toContain('/app/welcome')
            ->not->toContain('/app/subscribe')
            ->not->toContain('/pricing');
    }],
])->with('login paths');

test('after checkout the owner is handed to Welcome once, which then stays put', function (string $state) {
    $user = ownerInState($state);
    $this->actingAs($user);

    $this->get(route('app.billing.processing', ['from' => 'welcome']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('nextUrl', route('app.welcome')));

    $chain = followAppRedirects($this->get(route('app.subscribe', ['plan' => Slug::Querubim->value])));

    expect($chain)->toBe([route('app.welcome'), route('app.welcome.persona')])
        ->and(subscribeWelcomeSwitches(array_merge([route('app.subscribe')], $chain)))->toBe(1);
})->with(['trialing', 'active']);

test('without access the Welcome steps only point at checkout', function (string $state, array $session, string $routeName, array $parameters) {
    $user = ownerInState($state);

    $chain = followAppRedirects($this->withSession($session)->actingAs($user)->get(route('app.welcome.persona')));

    expect($chain[0])->toBe(route($routeName, $parameters))
        ->and(subscribeWelcomeSwitches(array_merge([route('app.welcome.persona')], $chain)))->toBeLessThanOrEqual(1)
        ->and(implode(' ', array_slice($chain, 1)))->not->toContain('/app/welcome');
})->with([
    'no plan' => ['none', [], 'marketing.pricing', []],
    'plan picked' => ['plan', ['selected_plan_slug' => Slug::Querubim->value], 'app.subscribe', ['plan' => Slug::Querubim->value]],
]);

test('nobody starts connecting a social network before paying', function (string $state, array $session) {
    $user = ownerInState($state);

    $response = $this->withSession($session)->actingAs($user)->get(route('app.social.linkedin.connect'));

    expect((string) $response->headers->get('Location'))->not->toContain('linkedin.com');
    $response->assertRedirect();
    expect(followAppRedirects($response))->each->not->toContain('/app/welcome');
})->with([
    'no plan' => ['none', []],
    'plan picked' => ['plan', ['selected_plan_slug' => Slug::Querubim->value]],
]);
