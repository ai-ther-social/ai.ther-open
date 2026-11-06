<?php

declare(strict_types=1);

use App\Enums\User\Goal;
use App\Enums\User\Persona;
use App\Enums\User\PreviousSoftware;
use App\Enums\User\ReferralSource;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;

/**
 * A paying owner (Welcome runs after Checkout) who already answered every
 * Welcome question, so each step renders instead of bouncing back to an
 * earlier one.
 */
function welcomeStepsOwner(): User
{
    $user = User::factory()->create();
    $user->update([
        'persona' => Persona::Agency->value,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::Buffer->value,
        'referral_source' => ReferralSource::cases()[0]->value,
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);

    return $user->fresh();
}

/**
 * The layout links every earlier step from the progress bar, so a route
 * helper missing from its imports only throws once a step past the first
 * renders. That blanked the goals page in production.
 */
test('every welcome step past the first renders without a JavaScript error', function (string $route) {
    config(['trypost.self_hosted' => false]);

    $this->actingAs(welcomeStepsOwner());

    $path = route($route, absolute: false);

    $page = visit(route($route));
    waitFor($page, '@welcome-step-1');

    // Vue reports a render error through console.error, not as an uncaught
    // exception, so only the rendered progress bar proves the page painted.
    $page->assertPathIs($path)
        ->assertVisible('@welcome-step-1')
        ->assertNoJavaScriptErrors();
})->with([
    'goals' => 'app.welcome.goals',
    'software' => 'app.welcome.software',
    'referral source' => 'app.welcome.referral-source',
    'connect' => 'app.welcome.connect',
]);

/**
 * Software comes from the upstream and puts its button in the layout's
 * `actions` slot. Without that slot the owner could pick a tool but never
 * continue.
 */
test('the steps that put their button in the actions slot show it', function (string $route, string $button) {
    config(['trypost.self_hosted' => false]);

    $this->actingAs(welcomeStepsOwner());

    $page = visit(route($route));
    waitFor($page, "@{$button}");

    $page->assertVisible('@welcome-actions')
        ->assertVisible("@{$button}")
        ->assertNoJavaScriptErrors();
})->with([
    'software' => ['app.welcome.software', 'welcome-software-continue'],
]);

test('a subscriber who finished onboarding is sent from processing to the calendar', function () {
    config(['trypost.self_hosted' => false]);

    $user = welcomeStepsOwner();
    $user->account->update([
        'plan_id' => Plan::query()->value('id') ?? Plan::factory()->create()->id,
        'onboarding_completed_at' => now(),
    ]);

    $this->actingAs($user->fresh());

    $calendarPath = route('app.calendar', absolute: false);

    $page = visit(route('app.billing.processing'));
    waitForPath($page, $calendarPath);

    $page->assertPathIs($calendarPath)
        ->assertNoJavaScriptErrors();
});

test('a new subscriber is sent from processing to the first Welcome question', function () {
    config(['trypost.self_hosted' => false]);

    $user = welcomeStepsOwner();
    $user->update(['persona' => null, 'goals' => null, 'previous_software' => null, 'referral_source' => null]);

    $this->actingAs($user->fresh());

    $personaPath = route('app.welcome.persona', absolute: false);

    $page = visit(route('app.billing.processing', ['from' => 'welcome']));
    waitForPath($page, $personaPath);

    $page->assertPathIs($personaPath)
        ->assertVisible('@welcome-step-1')
        ->assertNoJavaScriptErrors();
});
