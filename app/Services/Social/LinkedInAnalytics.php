<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Enums\SocialAccount\Status;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\Social\Concerns\HasSocialHttpClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class LinkedInAnalytics
{
    use HasSocialHttpClient;

    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('trypost.platforms.linkedin.api');
    }

    /**
     * Member stats live on the unversioned `/v2/socialActions` edge;
     * `/rest/socialActions` and `memberCreatorPostAnalytics` both 403 with a
     * member token, so this cannot fold into LinkedInPageAnalytics.
     *
     * @see https://learn.microsoft.com/en-us/linkedin/marketing/community-management/shares/network-update-social-actions
     *
     * @return array<int, array{label: string, value: int}>|array{unsupported: true, reason: string}
     */
    public function fetchPostMetrics(Post $post): array
    {
        if (! $post->platform_post_id) {
            return ['unsupported' => true, 'reason' => 'missing_post_id'];
        }

        $bound = $post->socialAccount;
        $accounts = $bound ? collect([$bound]) : $this->connectedWorkspaceAccounts($post);

        if ($accounts->isEmpty()) {
            return ['unsupported' => true, 'reason' => 'missing_post_id'];
        }

        foreach ($accounts as $account) {
            $metrics = $this->metricsFrom($account, $post);

            if ($metrics !== null) {
                return $metrics;
            }

            // Only fan out when we do not know which account published: the
            // share belongs to the member whose token owns it, so a second
            // token answering here would attribute their engagement to this post.
            if ($bound) {
                return ['unsupported' => true, 'reason' => 'api_error'];
            }
        }

        return ['unsupported' => true, 'reason' => 'api_error'];
    }

    /**
     * Disconnect nulls `social_account_id`, so a published row can outlive its
     * account and needs every connected workspace token as a candidate.
     *
     * @return Collection<int, SocialAccount>
     */
    private function connectedWorkspaceAccounts(Post $post): Collection
    {
        $workspaceId = $post->workspace_id;

        if (! $workspaceId) {
            return collect();
        }

        return SocialAccount::query()
            ->where('workspace_id', $workspaceId)
            ->where('platform', $post->platform)
            ->where('status', Status::Connected)
            ->orderBy('created_at')
            ->get();
    }

    /**
     * @return array<int, array{label: string, value: int}>|null
     */
    private function metricsFrom(SocialAccount $account, Post $post): ?array
    {
        if ($account->needsProactiveTokenRefresh()) {
            app(ConnectionVerifier::class)->refreshToken($account);
            $account->refresh();
        }

        $shareUrn = urlencode((string) $post->platform_post_id);

        $response = $this->socialHttp()
            ->withToken($account->access_token)
            ->get("{$this->baseUrl}/v2/socialActions/{$shareUrn}");

        if ($response->failed()) {
            Log::warning('LinkedIn post metrics fetch failed', [
                'body' => $this->redactResponseBody($response->body()),
            ]);

            return null;
        }

        $data = $response->json();

        return [
            ['label' => __('analytics.metrics.likes'), 'value' => (int) data_get($data, 'likesSummary.totalLikes', 0)],
            ['label' => __('analytics.metrics.comments'), 'value' => (int) data_get($data, 'commentsSummary.aggregatedTotalComments', 0)],
        ];
    }
}
