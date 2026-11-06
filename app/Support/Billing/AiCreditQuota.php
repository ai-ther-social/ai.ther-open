<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Models\Account;
use App\Support\BillingCycle;
use Illuminate\Auth\Access\Response;

final class AiCreditQuota
{
    public function inspect(Account $account): Response
    {
        if (config('trypost.self_hosted')) {
            return Response::allow();
        }

        if (! $account->hasAppAccess()) {
            return Response::deny(__('billing.flash.subscription_required'));
        }

        $cycle = BillingCycle::for($account);
        $limit = $cycle->creditAllotment();

        if ($cycle->usedCredits() >= $limit) {
            return Response::deny(__('billing.flash.credits_exhausted', [
                'limit' => (string) $limit,
            ]));
        }

        return Response::allow();
    }
}
