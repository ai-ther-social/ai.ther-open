<?php

declare(strict_types=1);

namespace App\Enums\Billing;

enum PlanChangeTiming: string
{
    case Immediate = 'immediate';
    case EndOfCycle = 'end_of_cycle';
}
