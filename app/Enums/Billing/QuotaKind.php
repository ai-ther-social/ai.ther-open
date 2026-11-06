<?php

declare(strict_types=1);

namespace App\Enums\Billing;

enum QuotaKind: string
{
    case Content = 'content';
    case PublicationCredit = 'publication_credit';
}
