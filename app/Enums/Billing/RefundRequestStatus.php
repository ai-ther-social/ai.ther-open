<?php

declare(strict_types=1);

namespace App\Enums\Billing;

enum RefundRequestStatus: string
{
    case Received = 'received';
    case Reviewing = 'reviewing';
    case Approved = 'approved';
    case Denied = 'denied';
    case Refunded = 'refunded';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * @return list<string>
     */
    public static function blockingValues(): array
    {
        return [
            self::Received->value,
            self::Reviewing->value,
            self::Approved->value,
            self::Refunded->value,
        ];
    }

    public function isBlockingDuplicate(): bool
    {
        return in_array($this, [
            self::Received,
            self::Reviewing,
            self::Approved,
            self::Refunded,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Denied, self::Refunded], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Reviewing => 'Reviewing',
            self::Approved => 'Approved',
            self::Denied => 'Denied',
            self::Refunded => 'Refunded',
        };
    }
}
