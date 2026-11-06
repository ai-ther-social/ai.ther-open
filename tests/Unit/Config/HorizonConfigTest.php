<?php

declare(strict_types=1);

/**
 * Horizon only starts supervisors for the environment it matches, and Laravel's
 * own docs warn that forgetting to list an environment leaves it processing
 * nothing. That is not a loud failure: `horizon:status` still says "running"
 * while every queue backs up and delayed retries never fire, so nothing in the
 * app reports it. Staging ran that way until it stalled a real publish.
 */
test('every environment that can run horizon resolves to real supervisors', function (string $environment) {
    $environments = config('horizon.environments');

    $resolved = $environments[$environment] ?? $environments['*'] ?? null;

    expect($resolved)->toBeArray()->not->toBeEmpty();

    $supervisors = array_keys($resolved);

    // The publishing queue is the one whose absence is invisible from the
    // outside, so pin it explicitly rather than just asserting "not empty".
    expect($supervisors)
        ->toContain('supervisor-1')
        ->toContain('social-publishing')
        ->toContain('ai-assistant')
        ->toContain('automations');
})->with([
    'production',
    'local',
    'staging',
    'testing',
]);

test('the publishing supervisor consumes the social queues', function () {
    $queues = config('horizon.defaults.social-publishing.queue');

    expect($queues)->toBeArray()->toContain('social-tiktok');
});
