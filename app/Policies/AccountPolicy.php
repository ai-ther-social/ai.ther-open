<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\User;
use App\Support\Billing\AiCreditQuota;
use Illuminate\Auth\Access\Response;

class AccountPolicy
{
    public function __construct(private AiCreditQuota $aiCreditQuota) {}

    public function update(User $user, Account $account): bool
    {
        return $user->id === $account->owner_id;
    }

    public function manageBilling(User $user, Account $account): bool
    {
        return $user->id === $account->owner_id;
    }

    /**
     * Authorize using AI features. Requires an active subscription (or trial)
     * and remaining monthly credits. Manual post creation is unaffected — only
     * AI calls are gated by this check.
     */
    public function useAi(User $user, Account $account): Response
    {
        return $this->aiCreditQuota->inspect($account);
    }

    /**
     * Only the account owner may change subscription tier or billing interval.
     * Tier compatibility is validated by the billing action.
     */
    public function swapPlan(User $user, Account $account): Response
    {
        if ($user->id !== $account->owner_id) {
            return Response::deny(__('billing.flash.cannot_manage'));
        }

        return Response::allow();
    }
}
