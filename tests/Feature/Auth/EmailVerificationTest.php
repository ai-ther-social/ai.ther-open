<?php

declare(strict_types=1);

use App\Models\Plan;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    // These assertions compare English copy; pin the UI language instead of
    // depending on the shipped default.
    config(['languages.default' => 'en']);
});

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk();
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertOk()->assertInertia(fn ($page) => $page
        ->component('auth/VerifyEmail', false)
        ->where('verified', true)
        ->where('delaySeconds', 5)
        ->where('redirectUrl', route('app.calendar', ['verified' => 1]))
    );
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    Event::assertNotDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('email is not verified with invalid user id', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => 123, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl);

    Event::assertNotDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('verified user is redirected to dashboard from verification prompt', function () {
    $user = User::factory()->create();

    Event::fake();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    Event::assertNotDispatched(Verified::class);
    $response->assertRedirect(route('app.calendar', absolute: false));
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/VerifyEmail', false)
            ->where('verified', true)
            ->where('redirectUrl', route('app.calendar', ['verified' => 1])));

    Event::assertNotDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('verification email has no manage-notifications link — it is a transactional, unauthenticated email', function () {
    $user = User::factory()->unverified()->create();

    $html = view('mail.email-verification', [
        'title' => 'Verify your email address',
        'previewText' => 'Please verify your email address.',
        'user' => $user,
        'url' => 'https://example.com/verify',
    ])->render();

    expect($html)->not->toContain('Manage notifications');
});

test('an unverified user can correct a mistyped email address', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);

    $this->actingAs($user)
        ->put(route('verification.update-email'), ['email' => 'fixed@example.com'])
        ->assertRedirect(route('verification.notice'));

    $user->refresh();

    expect($user->email)->toBe('fixed@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('an unverified user can resend verification to the same email address', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create(['email' => 'same@example.com']);

    $this->actingAs($user)
        ->put(route('verification.update-email'), ['email' => $user->email])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-link-sent');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('a verified user cannot change their email through the verification flow', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('verification.update-email'), ['email' => 'other@example.com'])
        ->assertForbidden();

    expect($user->fresh()->email)->not->toBe('other@example.com');
});

test('verified saas owner without a selected plan continues to pricing', function () {
    config(['trypost.self_hosted' => false]);
    $user = User::factory()->unverified()->create();
    $user->account->update(['owner_id' => $user->id]);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/VerifyEmail', false)
            ->where('verified', true)
            ->where('redirectUrl', route('home')));
});

test('verified saas owner with a selected annual interval continues to the yearly checkout', function () {
    config(['trypost.self_hosted' => false]);
    $user = User::factory()->unverified()->create();
    $user->account->update(['owner_id' => $user->id]);

    $plan = Plan::where('slug', 'querubim')->firstOrFail();
    $user->account->update(['plan_id' => $plan->id]);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->withSession(['selected_plan_slug' => 'querubim', 'selected_billing_interval' => 'yearly'])
        ->actingAs($user)
        ->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('redirectUrl', route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly'])));
});

test('annual signup chooses a payment method after verification when prepaid checkout is enabled', function () {
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.annual_manual_checkout', true);
    $user = User::factory()->unverified()->create();
    $user->account->update(['owner_id' => $user->id]);

    $plan = Plan::where('slug', 'querubim')->firstOrFail();
    $user->account->update(['plan_id' => $plan->id]);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->withSession(['selected_plan_slug' => 'querubim', 'selected_billing_interval' => 'yearly'])
        ->actingAs($user)
        ->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('redirectUrl', route('marketing.pricing', ['interval' => 'yearly']))
            ->where('continue', 'Choose payment method'));

    $this->get(route('verification.notice'))
        ->assertRedirect(route('marketing.pricing', ['interval' => 'yearly']));
});

test('a saved checkout destination cannot skip the annual payment choice after verification', function () {
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.annual_manual_checkout', true);
    $user = User::factory()->create();
    $user->account->update(['owner_id' => $user->id]);

    $this->withSession([
        'selected_plan_slug' => 'querubim',
        'selected_billing_interval' => 'yearly',
        'url.intended' => route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly']),
    ])->actingAs($user)
        ->get(route('verification.notice'))
        ->assertRedirect(route('marketing.pricing', ['interval' => 'yearly']))
        ->assertSessionMissing('url.intended');
});
