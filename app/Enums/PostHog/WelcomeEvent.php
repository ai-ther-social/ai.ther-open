<?php

declare(strict_types=1);

namespace App\Enums\PostHog;

enum WelcomeEvent: string
{
    case Persona = 'welcome.persona';
    case Goals = 'welcome.goals';
    case Software = 'welcome.software';
    case Referral = 'welcome.referral';
    case Connect = 'welcome.connect';

    /** @return list<string> */
    public static function funnel(): array
    {
        return [
            self::Persona->value,
            self::Goals->value,
            self::Referral->value,
            self::Connect->value,
        ];
    }
}
