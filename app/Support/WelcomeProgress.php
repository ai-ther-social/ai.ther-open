<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\User\Goal;
use App\Models\User;

/**
 * Where an owner is in the Welcome questionnaire.
 *
 * Welcome runs after Checkout: payment first, then persona → goals →
 * software → referral source → connect, then the in-app onboarding.
 * Connect persists nothing of its own, so the questionnaire counts as
 * answered once the referral source is saved.
 */
class WelcomeProgress
{
    /**
     * The route of the first unanswered Welcome step, or null once every
     * question has an answer.
     */
    public static function nextStepRoute(User $user): ?string
    {
        return match (true) {
            blank($user->persona) => 'app.welcome.persona',
            ! Goal::containsCurrent($user->goals) => 'app.welcome.goals',
            blank($user->previous_software) => 'app.welcome.software',
            blank($user->referral_source) => 'app.welcome.referral-source',
            default => null,
        };
    }

    /**
     * Only account owners answer Welcome; members join an account that the
     * owner already set up.
     */
    public static function isPending(User $user): bool
    {
        return $user->isAccountOwner() && self::nextStepRoute($user) !== null;
    }
}
