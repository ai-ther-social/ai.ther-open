<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

test('status page renders live operational health checks without sensitive details', function () {
    $response = $this->get('/status');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('marketing/Status')
            ->where('overallStatus', 'operational')
            ->whereType('checkedAt', 'string')
            ->has('components', 3)
            ->where('components.0.key', 'application')
            ->where('components.0.status', 'operational')
            ->whereType('components.0.latencyMs', 'integer')
            ->where('components.1.key', 'database')
            ->where('components.1.status', 'operational')
            ->whereType('components.1.latencyMs', 'integer')
            ->where('components.2.key', 'cache')
            ->where('components.2.status', 'operational')
            ->whereType('components.2.latencyMs', 'integer')
        );
});

test('status page reports degraded status cleanly when cache probe fails', function () {
    Cache::shouldReceive('put')
        ->once()
        ->andThrow(new RuntimeException('sensitive-redis-password@internal-host'));

    $response = $this->get('/status');

    $response->assertOk()
        ->assertDontSee('sensitive-redis-password')
        ->assertDontSee('internal-host')
        ->assertInertia(fn (Assert $page) => $page
            ->component('marketing/Status')
            ->where('overallStatus', 'degraded')
            ->where('components.0.key', 'application')
            ->where('components.0.status', 'operational')
            ->where('components.1.key', 'database')
            ->where('components.1.status', 'operational')
            ->where('components.2.key', 'cache')
            ->where('components.2.status', 'degraded')
        );
});
