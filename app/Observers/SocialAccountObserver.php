<?php

declare(strict_types=1);

namespace App\Observers;

use App\Actions\Analytics\DispatchAccountAnalytics;
use App\Actions\SocialAccount\ListPinterestBoards;
use App\Enums\SocialAccount\Platform;
use App\Enums\SocialAccount\Status;
use App\Events\OnboardingStatusUpdated;
use App\Exceptions\SocialAccount\NetworkAlreadyConnectedException;
use App\Jobs\PostHog\IdentifyConnectedPlatforms;
use App\Jobs\PostHog\SyncAccountUsage;
use App\Jobs\PostHog\TrackSocialAccountConnectionLost;
use App\Models\SocialAccount;
use App\Services\PostHogService;
use App\Services\Repurpose\RepurposeAccountSync;
use Illuminate\Support\Facades\DB;

class SocialAccountObserver
{
    /**
     * Enforce one connected account per social network per workspace. Variants
     * of the same network (LinkedIn profile/page, Instagram standalone/Facebook)
     * collapse via Platform::network(). Reconnecting an existing account updates
     * the row and never reaches this hook. Bypassed when
     * trypost.allow_multiple_social_accounts is true.
     */
    public function creating(SocialAccount $socialAccount): void
    {
        // New channels are appended after the workspace's existing ones.
        if ($socialAccount->position === null) {
            $last = SocialAccount::withoutGlobalScopes()
                ->where('workspace_id', $socialAccount->workspace_id)
                ->max('position');

            $socialAccount->position = $last === null ? 0 : ((int) $last) + 1;
        }

        if (! $socialAccount->platform instanceof Platform) {
            return;
        }

        if (SocialAccount::occupiesNetwork((string) $socialAccount->workspace_id, $socialAccount->platform)) {
            throw new NetworkAlreadyConnectedException($socialAccount->platform);
        }
    }

    public function created(SocialAccount $socialAccount): void
    {
        $this->syncUsageAndOnboarding($socialAccount);

        // A channel connected straight into the app (or seeded as connected)
        // starts collecting analytics right away.
        if ($socialAccount->status === Status::Connected) {
            app(DispatchAccountAnalytics::class)->handle($socialAccount);
        }
    }

    /**
     * Before the row is gone: the repurpose rows reference it through a
     * null-on-delete FK, so after the delete nothing can be found by id.
     */
    public function deleting(SocialAccount $socialAccount): void
    {
        app(RepurposeAccountSync::class)->accountRemoved($socialAccount);
    }

    public function deleted(SocialAccount $socialAccount): void
    {
        $this->syncUsageAndOnboarding($socialAccount);
        $this->forgetPinterestBoards($socialAccount);
    }

    public function updated(SocialAccount $socialAccount): void
    {
        app(RepurposeAccountSync::class)->accountChanged($socialAccount);

        // A fresh token can see a different set of boards.
        if ($socialAccount->wasChanged('access_token')) {
            $this->forgetPinterestBoards($socialAccount);
        }

        if (! $socialAccount->wasChanged('status')) {
            return;
        }

        $wasConnected = $socialAccount->getRawOriginal('status') === Status::Connected->value;
        $isConnected = $socialAccount->status === Status::Connected;
        $connectionChanged = $socialAccount->wasChanged('status') && $wasConnected !== $isConnected;

        if ($connectionChanged) {
            $this->identifyConnectedPlatforms($socialAccount);
            $this->notifyOnboarding($socialAccount);
        }

        if ($connectionChanged && $isConnected) {
            app(DispatchAccountAnalytics::class)->handle($socialAccount);
        }

        if ($connectionChanged && $wasConnected) {
            $status = $socialAccount->status;

            DB::afterCommit(function () use ($socialAccount, $status): void {
                rescue(function () use ($socialAccount, $status): void {
                    TrackSocialAccountConnectionLost::dispatchIf(PostHogService::isEnabled(), (string) $socialAccount->id, $status);
                });
            });
        }
    }

    private function forgetPinterestBoards(SocialAccount $socialAccount): void
    {
        if ($socialAccount->platform === Platform::Pinterest) {
            ListPinterestBoards::forget($socialAccount->id);
        }
    }

    private function syncUsageAndOnboarding(SocialAccount $socialAccount): void
    {
        $this->syncUsage($socialAccount);
        $this->identifyConnectedPlatforms($socialAccount);

        if ($socialAccount->status === Status::Connected) {
            $this->notifyOnboarding($socialAccount);
        }
    }

    private function identifyConnectedPlatforms(SocialAccount $socialAccount): void
    {
        if (! PostHogService::isEnabled()) {
            return;
        }

        IdentifyConnectedPlatforms::dispatch((string) $socialAccount->workspace_id);
    }

    /**
     * First usable connect / last disconnect for the account.
     * Actor-less → syncAndNotify falls back to the account owner.
     */
    private function notifyOnboarding(SocialAccount $socialAccount): void
    {
        $socialAccount->loadMissing('workspace.account');

        $account = $socialAccount->workspace?->account;

        if (! $account?->isOnboardingOpen()) {
            return;
        }

        $hasOtherConnections = SocialAccount::query()
            ->whereIn('workspace_id', $account->workspaces()->select('id'))
            ->whereKeyNot($socialAccount->id)
            ->where('status', Status::Connected)
            ->exists();

        if (! $hasOtherConnections) {
            OnboardingStatusUpdated::dispatchForWorkspace($socialAccount->workspace_id);
        }
    }

    private function syncUsage(SocialAccount $socialAccount): void
    {
        if (PostHogService::isEnabled()) {
            SyncAccountUsage::dispatch(
                (string) $socialAccount->workspace->account_id,
                (string) $socialAccount->workspace_id,
            );
        }
    }
}
