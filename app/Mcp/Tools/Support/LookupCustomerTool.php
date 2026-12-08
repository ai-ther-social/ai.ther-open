<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Models\Account;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('Look up a customer account and associated users by email, account_id, user_id, or stripe_id. Returns matching accounts with owner details, plan, lifecycle stage, subscription status, and creation timestamp.')]
class LookupCustomerTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'email' => ['nullable', 'string', 'max:255'],
            'account_id' => ['nullable', 'uuid'],
            'user_id' => ['nullable', 'uuid'],
            'stripe_id' => ['nullable', 'string', 'max:255'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $email = isset($validated['email']) ? trim((string) $validated['email']) : null;
        $accountId = $validated['account_id'] ?? null;
        $userId = $validated['user_id'] ?? null;
        $stripeId = isset($validated['stripe_id']) ? trim((string) $validated['stripe_id']) : null;
        $limit = (int) ($validated['limit'] ?? 10);

        if (blank($email) && blank($accountId) && blank($userId) && blank($stripeId)) {
            return Response::error('Provide at least one search filter: email, account_id, user_id, or stripe_id.');
        }

        $matchedUsers = collect();

        if (filled($email) || filled($userId)) {
            $matchedUsers = User::query()
                ->when(filled($userId), fn (Builder $query): Builder => $query->whereKey($userId))
                ->when(filled($email), fn (Builder $query): Builder => $query->whereLike('email', "%{$email}%"))
                ->limit($limit)
                ->get();
        }

        $userAccountIds = $matchedUsers
            ->pluck('account_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $matchedUserIds = $matchedUsers
            ->pluck('id')
            ->values()
            ->all();

        $accounts = Account::query()
            ->with(['owner', 'plan', 'subscriptions'])
            ->withCount(['workspaces', 'users'])
            ->where(function (Builder $query) use ($accountId, $stripeId, $userAccountIds, $matchedUserIds, $email, $userId): void {
                if (filled($accountId)) {
                    $query->orWhereKey($accountId);
                }

                if (filled($stripeId)) {
                    $query->orWhereLike('stripe_id', "%{$stripeId}%");
                }

                if (filled($email) || filled($userId)) {
                    if ($userAccountIds !== []) {
                        $query->orWhereIn('id', $userAccountIds);
                    }

                    if ($matchedUserIds !== []) {
                        $query->orWhereIn('owner_id', $matchedUserIds);
                    }

                    if ($userAccountIds === [] && $matchedUserIds === [] && blank($accountId) && blank($stripeId)) {
                        $query->whereRaw('1 = 0');
                    }
                }
            })
            ->latest('created_at')
            ->limit($limit)
            ->get();

        return Response::structured([
            'count' => $accounts->count(),
            'accounts' => $accounts->map(fn (Account $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'stripe_id' => $account->stripe_id,
                'owner' => $account->owner ? [
                    'id' => $account->owner->id,
                    'name' => $account->owner->name,
                    'email' => $account->owner->email,
                    'email_verified_at' => $account->owner->email_verified_at?->toIso8601String(),
                    'locale' => $account->owner->preferredLocale(),
                    'timezone' => $account->owner->timezone,
                ] : null,
                'plan' => $account->plan ? [
                    'id' => $account->plan->id,
                    'slug' => $account->plan->slug->value,
                    'name' => $account->plan->name,
                    'workspace_limit' => $account->plan->workspace_limit,
                ] : null,
                'lifecycle_stage' => $account->lifecycle_stage?->value,
                'lifecycle_stage_changed_at' => $account->lifecycle_stage_changed_at?->toIso8601String(),
                'activated_at' => $account->activated_at?->toIso8601String(),
                'first_paid_at' => $account->first_paid_at?->toIso8601String(),
                'has_app_access' => $account->hasAppAccess(),
                'subscription_status' => $account->subscriptionStatus(),
                'is_past_due' => $account->isPastDue(),
                'is_on_trial' => $account->isOnTrial(),
                'workspaces_count' => (int) $account->workspaces_count,
                'users_count' => (int) $account->users_count,
                'created_at' => $account->created_at?->toIso8601String(),
            ])->values()->all(),
            'matched_users' => $matchedUsers->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'account_id' => $user->account_id,
                'current_workspace_id' => $user->current_workspace_id,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'locale' => $user->preferredLocale(),
                'created_at' => $user->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string()->description('Customer email address (exact or partial match).'),
            'account_id' => $schema->string()->description('Exact account UUID.'),
            'user_id' => $schema->string()->description('Exact user UUID.'),
            'stripe_id' => $schema->string()->description('Stripe customer ID (e.g. cus_...).'),
            'limit' => $schema->integer()->description('Maximum number of records to return (1-50, default 10).'),
        ];
    }
}
