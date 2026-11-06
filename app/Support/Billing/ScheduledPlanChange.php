<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;

final readonly class ScheduledPlanChange
{
    public function __construct(
        public string $stripeScheduleId,
        public CarbonImmutable $effectiveAt,
    ) {}
}
