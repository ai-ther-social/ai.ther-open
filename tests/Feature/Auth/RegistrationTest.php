<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Enums\User\Locale;
use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.public_registration', false);
});

function createTestInvite(string $email): Invite
{
    $account = Account::factory()->create();
    $owner = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $owner->id,
    ]);

    return Invite::factory()->create([
        'account_id' => $account->id,
        'invited_by' => $owner->id,
        'email' => $email,
        'workspaces' => [$workspace->id],
    ]);
}

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('authenticated users can access registration to switch accounts', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('register'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/Register')
            ->where('auth.user.id', $user->id));
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false));
});

test('new users must accept the terms', function () {
    $this->post(route('register.store'), [
        'name' => 'No Terms',
        'email' => 'no-terms@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ])->assertSessionHasErrors('terms');

    expect(User::where('email', 'no-terms@example.com')->exists())->toBeFalse();
});

test('registration attempts are throttled per IP', function () {
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->post(route('register.store'), [
            'name' => 'Spam',
            'email' => "spam{$attempt}@example.com",
        ])->assertSessionHasErrors();
    }

    $this->post(route('register.store'), [
        'name' => 'Spam',
        'email' => 'spam-final@example.com',
    ])->assertStatus(429);
});

test('new users with app access continue from registration into onboarding', function () {
    config()->set('trypost.billing.require_card_for_trial', false);

    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Onboarding User',
        'email' => 'onboarding@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ])->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'onboarding@example.com')->firstOrFail();
    $user->markEmailAsVerified();

    // Access already exists (no-card trial), so Welcome asks its questions
    // first; the onboarding checklist stays reachable.
    $this->get(route('app.welcome'))
        ->assertRedirect(route('app.welcome.persona'));

    $this->get(route('app.onboarding'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('onboarding/Index', false)
            ->where('status.all_complete', false)
            ->where('status.show_progress', true));
});

test('registration preserves the selected launch plan', function () {
    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Anjo User',
        'email' => 'anjo@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
        'plan' => 'anjo',
    ])->assertRedirect(route('verification.notice', absolute: false));

    expect(User::where('email', 'anjo@example.com')->firstOrFail()->account->plan->slug)
        ->toBe(Slug::Anjo);
});

test('registration carries the selected annual interval into the verified checkout URL', function () {
    $this->get(route('register', ['plan' => 'anjo', 'interval' => 'yearly']))->assertOk();

    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Annual User',
        'email' => 'annual@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
        'plan' => 'anjo',
        'interval' => 'yearly',
    ])->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'annual@example.com')->firstOrFail();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/VerifyEmail', false)
            ->where('redirectUrl', route('app.subscribe', ['plan' => 'anjo', 'interval' => 'yearly'])));
});

test('annual registration presents both recurring and prepaid payment terms when enabled', function () {
    config()->set('trypost.billing.annual_manual_checkout', true);

    $this->get(route('register', ['plan' => 'anjo', 'interval' => 'yearly']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/Register', false)
            ->where('annualManualCheckout', true));
});

test('email signup without a selected plan verifies before choosing a plan', function () {
    $this->get(route('register'))->assertOk();

    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Choose Plan',
        'email' => 'choose-plan@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
        'plan' => 'querubim',
    ])->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'choose-plan@example.com')->firstOrFail();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('redirectUrl', route('home')));
});

test('annual interval selected on the register page survives a registration without the interval field', function () {
    $this->get(route('register', ['plan' => 'anjo', 'interval' => 'yearly']))->assertOk();

    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Session Annual',
        'email' => 'session-annual@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
        'plan' => 'anjo',
    ])->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'session-annual@example.com')->firstOrFail();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('redirectUrl', route('app.subscribe', ['plan' => 'anjo', 'interval' => 'yearly'])));
});

test('registration rejects an unsupported billing interval', function () {
    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Weekly User',
        'email' => 'weekly@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
        'plan' => 'anjo',
        'interval' => 'weekly',
    ])->assertSessionHasErrors('interval');

    expect(User::where('email', 'weekly@example.com')->exists())->toBeFalse();
});

test('register page exposes the selected plan in every supported locale', function (string $locale) {
    $this->withUnencryptedCookie('locale', $locale)
        ->get(route('register', ['plan' => 'serafim']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/Register')
            ->where('locale', $locale)
            ->where('selectedPlan.slug', 'serafim')
            ->where('selectedPlan.monthly_price_cents', 17900));
})->with(['pt-BR', 'en', 'es']);

test('new users get a default workspace on registration', function () {
    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ]);

    $user = User::where('email', 'test@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->account_id)->not->toBeNull();
    expect($user->workspaces()->count())->toBe(1);
    expect($user->workspaces()->first()->name)->toBe("Test User's Workspace");
    expect($user->current_workspace_id)->toBe($user->workspaces()->first()->id);
});

test('new users do not have verified email by default', function () {
    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ]);

    $user = User::where('email', 'test@example.com')->first();

    expect($user->email_verified_at)->toBeNull();
});

test('new users registering via invite have verified email automatically', function () {
    $account = Account::factory()->create();
    $owner = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $owner->id,
    ]);
    $invite = Invite::factory()->create([
        'account_id' => $account->id,
        'invited_by' => $owner->id,
        'email' => 'test@example.com',
        'workspaces' => [$workspace->id],
    ]);

    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
        'invite' => $invite->id,
    ]);

    $user = User::where('email', 'test@example.com')->first();

    expect($user->email_verified_at)->not->toBeNull();
});

test('register page returns 404 when self_hosted and no pending invite in session', function () {
    config()->set('trypost.self_hosted', true);

    $response = $this->get(route('register'));

    $response->assertNotFound();
});

test('register POST returns 404 when self_hosted and no pending invite in session', function () {
    config()->set('trypost.self_hosted', true);

    $response = $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Password123!',
    ]);

    $response->assertNotFound();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('register page renders when public registration is enabled for a self-hosted installation', function () {
    config()->set('trypost.self_hosted', true);
    config()->set('trypost.public_registration', true);

    $this->get(route('register'))->assertOk();
});

test('register page renders when self_hosted but session has pending invite', function () {
    config()->set('trypost.self_hosted', true);
    $invite = createTestInvite('invitee@example.com');

    $response = $this
        ->withSession(['pending_invite_id' => $invite->id])
        ->get(route('register'));

    $response->assertOk();
});

test('register page renders when self_hosted with invite query param and persists it to session', function () {
    config()->set('trypost.self_hosted', true);
    $invite = createTestInvite('invitee@example.com');

    $response = $this->get(route('register', ['invite' => $invite->id]));

    $response->assertOk();
    $response->assertSessionHas('pending_invite_id', $invite->id);
});

test('signup clears pending_invite_id from session', function () {
    config()->set('trypost.self_hosted', true);
    $invite = createTestInvite('invitee@example.com');

    $this->withSession(['pending_invite_id' => $invite->id])
        ->post(route('register.store'), [
            'terms' => '1',
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'locale' => 'en',
        ]);

    expect(session('pending_invite_id'))->toBeNull();
    expect(User::where('email', 'invitee@example.com')->exists())->toBeTrue();
});

test('register POST passes when self_hosted with invite query param even without prior session', function () {
    config()->set('trypost.self_hosted', true);
    $invite = createTestInvite('invitee@example.com');

    $response = $this->post(route('register.store', ['invite' => $invite->id]), [
        'name' => 'Invitee',
        'email' => 'invitee@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ]);

    $response->assertSessionHasNoErrors();
    expect(User::where('email', 'invitee@example.com')->exists())->toBeTrue();
});

test('register works normally when not self_hosted even with pending invite in session', function () {
    config()->set('trypost.self_hosted', false);

    $response = $this
        ->withSession(['pending_invite_id' => 'invite-abc'])
        ->post(route('register.store'), [
            'terms' => '1',
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'locale' => 'en',
        ]);

    $response->assertSessionHasNoErrors();
    expect(User::where('email', 'invitee@example.com')->exists())->toBeTrue();
    // Cleared regardless of mode, since signup consumes the marker.
    expect(session('pending_invite_id'))->toBeNull();
});

test('registration rejects a password confirmation mismatch', function () {
    $response = $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Mismatch User',
        'email' => 'mismatch@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'DifferentPassword123!',
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertGuest();
    expect(User::where('email', 'mismatch@example.com')->exists())->toBeFalse();
});

test('email registration without a locale stores the language the site is served in', function () {
    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Default Locale',
        'email' => 'default-locale@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice', absolute: false));

    expect(User::where('email', 'default-locale@example.com')->firstOrFail()->locale)
        ->toBe(Locale::PortugueseBrazil);
});

test('email registration follows the guest locale cookie', function () {
    $this->withUnencryptedCookie('locale', 'en')
        ->post(route('register.store'), [
            'terms' => '1',
            'name' => 'English Locale',
            'email' => 'english-locale@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice', absolute: false));

    expect(User::where('email', 'english-locale@example.com')->firstOrFail()->locale)
        ->toBe(Locale::English);
});

test('email registration keeps an explicit supported locale', function () {
    $this->post(route('register.store'), [
        'terms' => '1',
        'name' => 'Explicit Locale',
        'email' => 'explicit-locale@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'fr',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice', absolute: false));

    expect(User::where('email', 'explicit-locale@example.com')->firstOrFail()->locale)
        ->toBe(Locale::French);
});
