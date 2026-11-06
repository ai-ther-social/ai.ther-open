<?php

declare(strict_types=1);

namespace App\Actions\Workspace;

use App\Actions\Media\DeleteOwnedMedia;
use App\Actions\Media\DeleteWorkspaceMedia;
use App\Enums\SocialAccount\Platform;
use App\Jobs\Media\DeleteMediaFiles;
use App\Models\AccessToken;
use App\Models\Post;
use App\Models\Workspace;
use App\Support\Social\GoogleBusinessDerivativeCleaner;
use Illuminate\Support\Facades\DB;

class PurgeWorkspace
{
    /**
     * Delete every media row of the workspace (files go after commit) and the
     * workspace itself. Related posts/accounts/labels/etc. cascade via FK.
     */
    public static function execute(Workspace $workspace): void
    {
        $accessTokenIds = AccessToken::query()
            ->where('workspace_id', $workspace->id)
            ->pluck('id');

        DB::table('oauth_refresh_tokens')
            ->whereIn('access_token_id', $accessTokenIds)
            ->delete();
        DB::table('oauth_auth_codes')
            ->where('workspace_id', $workspace->id)
            ->delete();

        // Google Business keeps its own JPEG copies outside the media table;
        // they have to go before the posts that point at them.
        $workspace->posts()
            ->where('platform', Platform::GoogleBusiness)
            ->select(['id'])
            ->each(fn (Post $post) => app(GoogleBusinessDerivativeCleaner::class)->cleanup($post));

        // Rows first: the workspace's own media (logo, avatar) and every row a
        // post of the workspace owns. Both queue their files for deletion after
        // the commit, never inside it.
        $workspacePaths = DeleteWorkspaceMedia::purgeRecords($workspace);
        DeleteOwnedMedia::forWorkspace($workspace);

        if ($workspacePaths !== []) {
            DeleteMediaFiles::dispatch($workspacePaths)->afterCommit();
        }

        $workspace->delete();
    }
}
