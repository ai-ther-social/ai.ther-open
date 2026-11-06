<?php

declare(strict_types=1);

namespace App\Enums\Billing;

enum QuotaStatus: string
{
    case Reserved = 'reserved';
    case Captured = 'captured';
    case PendingConfirmation = 'pending_confirmation';
    case Released = 'released';
}
