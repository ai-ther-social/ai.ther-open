<?php

declare(strict_types=1);

use App\Enums\PostHog\WelcomeEvent;

test('welcome funnel contains only the legacy profiling steps', function () {
    expect(WelcomeEvent::funnel())->toBe([
        WelcomeEvent::Persona->value,
        WelcomeEvent::Goals->value,
        WelcomeEvent::Referral->value,
        WelcomeEvent::Connect->value,
    ]);
});
