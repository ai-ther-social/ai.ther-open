<?php

declare(strict_types=1);

namespace App\Actions\Workspace;

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\PlanEntitlements;
use Illuminate\Support\Facades\DB;

class CreateWorkspace
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function execute(User $user, array $data): Workspace
    {
        $attributes = array_filter([
            'name' => data_get($data, 'name'),
            'brand_website' => data_get($data, 'brand_website'),
            'brand_description' => data_get($data, 'brand_description'),
            'brand_voice_traits' => data_get($data, 'brand_voice_traits'),
            'brand_color' => data_get($data, 'brand_color'),
            'background_color' => data_get($data, 'background_color'),
            'text_color' => data_get($data, 'text_color'),
            'content_language' => data_get($data, 'content_language', app()->getLocale()),
        ], static fn ($value): bool => $value !== null);

        $workspace = DB::transaction(function () use ($user, $attributes): Workspace {
            $account = Account::query()->lockForUpdate()->findOrFail($user->account_id);

            PlanEntitlements::assertCanCreateWorkspace($account);

            $workspace = Workspace::create([
                ...$attributes,
                'account_id' => $user->account_id,
                'user_id' => $user->id,
            ]);

            $workspace->members()->attach($user->id, ['is_admin' => true, 'requires_approval' => false]);
            $user->switchWorkspace($workspace);

            return $workspace;
        });

        $user->account?->syncWorkspaceQuantity();

        return $workspace;
    }
}
