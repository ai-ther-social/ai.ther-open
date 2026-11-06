<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;

function onboardingVisualTestUser(): User
{
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    subscribeAccount($user->account);

    return $user->fresh();
}

function waitForOnboardingJourney(mixed $page): void
{
    $page->script(<<<'JS'
        (async () => {
            for (let i = 0; i < 100; i++) {
                const journey = document.querySelector('[data-testid="onboarding-journey"]');
                const steps = document.querySelectorAll('[data-testid^="onboarding-step-"]');

                if (journey?.getBoundingClientRect().height > 0 && steps.length === 3) return;

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

test('onboarding journey remains readable on mobile and desktop', function () {
    $this->actingAs(onboardingVisualTestUser());

    $page = visit(route('app.onboarding'))->resize(390, 844);

    waitForOnboardingJourney($page);

    $page->assertVisible('@onboarding-welcome')
        ->assertVisible('@onboarding-journey')
        ->assertVisible('@onboarding-step-mcp')
        ->assertVisible('@onboarding-step-social')
        ->assertVisible('@onboarding-step-first_post');

    $mobile = $page->script(<<<'JS'
        (() => {
            const journey = document.querySelector('[data-testid="onboarding-journey"]');
            const journeyRect = journey?.getBoundingClientRect();
            const steps = [...document.querySelectorAll('[data-testid^="onboarding-step-"]')];

            return {
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                journeyContained: Boolean(
                    journeyRect
                    && journeyRect.left >= 0
                    && journeyRect.right <= window.innerWidth
                ),
                readableSteps: steps.length === 3 && steps.every((step) => (
                    step.getBoundingClientRect().height >= 64
                    && step.scrollWidth - step.clientWidth <= 2
                    && step.innerText.trim().length > 10
                )),
                singleColumn: new Set(
                    steps.map((step) => Math.round(step.getBoundingClientRect().left))
                ).size === 1,
            };
        })()
    JS);

    expect($mobile['overflow'])->toBeLessThanOrEqual(2);
    expect($mobile['journeyContained'])->toBeTrue();
    expect($mobile['readableSteps'])->toBeTrue();
    expect($mobile['singleColumn'])->toBeTrue();

    $page->click('@onboarding-step-social')->wait(1);

    $page->assertVisible('@onboarding-social')
        ->assertNoJavaScriptErrors()
        ->resize(1440, 900);

    waitForOnboardingJourney($page);

    $desktop = $page->script(<<<'JS'
        (() => {
            const journey = document.querySelector('[data-testid="onboarding-journey"]');
            const content = document.querySelector('[data-testid="onboarding-social"]');
            const journeyRect = journey?.getBoundingClientRect();
            const contentRect = content?.getBoundingClientRect();

            return {
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                columnsAligned: Boolean(
                    journeyRect
                    && contentRect
                    && journeyRect.right < contentRect.left
                    && Math.abs(journeyRect.top - contentRect.top) <= 2
                ),
                journeyWidth: Math.round(journeyRect?.width ?? 0),
            };
        })()
    JS);

    expect($desktop['overflow'])->toBeLessThanOrEqual(2);
    expect($desktop['columnsAligned'])->toBeTrue();
    expect($desktop['journeyWidth'])->toBeGreaterThanOrEqual(280)->toBeLessThanOrEqual(320);
});
