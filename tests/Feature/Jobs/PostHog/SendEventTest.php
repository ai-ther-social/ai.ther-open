<?php

declare(strict_types=1);

use App\Jobs\PostHog\SendEvent;

test('job is queued on posthog queue', function () {
    $job = new SendEvent('capture', ['distinctId' => 'user-1', 'event' => 'test']);

    expect($job->queue)->toBe('posthog');
});

test('job skips execution when api key is missing', function () {
    config(['services.posthog.api_key' => null]);

    $job = new SendEvent('capture', ['distinctId' => 'user-1', 'event' => 'test']);

    // Should not throw - silently skips
    $job->handle();

    expect(true)->toBeTrue();
});

test('optional job skips execution when optional analytics are disabled', function () {
    config(['services.posthog.enabled' => true, 'services.posthog.api_key' => 'phc_test_key', 'services.posthog.optional_enabled' => false]);

    $job = new SendEvent('capture', ['distinctId' => 'user-1', 'event' => 'test'], optional: true);

    $job->handle();

    expect(true)->toBeTrue();
});

test('job has correct retry and timeout settings', function () {
    $job = new SendEvent('capture', []);

    expect($job->tries)->toBe(3);
    expect($job->timeout)->toBe(15);
});
