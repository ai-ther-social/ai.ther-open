<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Token;

class PurgeUserAccess
{
    /**
     * Revoke and remove user-owned access artifacts and delete user media rows.
     *
     * @return list<string> media paths for DeleteOrphanedMediaFiles after commit
     */
    public static function execute(User $user): array
    {
        $tokenIds = $user->tokens()->pluck('id');

        DB::table('oauth_refresh_tokens')
            ->whereIn('access_token_id', $tokenIds)
            ->delete();

        $user->tokens()->each(function (Token $token): void {
            $token->revoke();
        });

        DB::table('oauth_auth_codes')->where('user_id', $user->id)->delete();
        DB::table('oauth_device_codes')->where('user_id', $user->id)->delete();
        DB::table('oauth_clients')
            ->where('owner_type', Relation::getMorphAlias(User::class))
            ->where('owner_id', $user->id)
            ->delete();

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        // In-app notifications were removed with the upstream's `notifications`
        // table; only the email preference row survives.
        $user->notificationPreference()->delete();

        $userMediaQuery = Media::query()
            ->where('mediable_type', Relation::getMorphAlias(User::class))
            ->where('mediable_id', $user->id);

        /** @var list<string> $mediaPaths */
        $mediaPaths = $userMediaQuery->pluck('path')->all();
        $userMediaQuery->delete();

        return $mediaPaths;
    }
}
