<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Enums\Plan\Slug;
use App\Enums\UserWorkspace\Role;
use App\Models\Account;
use App\Models\Invite;
use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Validation\ValidationException;

final class PlanEntitlements
{
    public static function canCreateWorkspace(Account $account): bool
    {
        if (config('trypost.self_hosted')) {
            return true;
        }

        $limit = self::planFor($account)->workspace_limit;

        return $account->workspaces()->count() < $limit;
    }

    public static function assertCanCreateWorkspace(Account $account): void
    {
        if (self::canCreateWorkspace($account)) {
            return;
        }

        throw ValidationException::withMessages([
            'name' => __('workspaces.create.limit_reached', [
                'limit' => self::planFor($account)->workspace_limit,
            ]),
        ]);
    }

    public static function assertCanAddRole(Workspace $workspace, Role $role): void
    {
        if (self::canAddRole($workspace, $role)) {
            return;
        }

        $plan = self::effectivePlan($workspace->account()->firstOrFail());

        throw ValidationException::withMessages([
            'role' => __('settings.members.errors.editor_limit_reached', [
                'limit' => $plan->editor_limit,
            ]),
        ]);
    }

    public static function canAddRole(Workspace $workspace, Role $role): bool
    {
        if (config('trypost.self_hosted') || ! self::isEditorRole($role)) {
            return true;
        }

        $plan = self::effectivePlan($workspace->account()->firstOrFail());

        return self::editorSeatsUsed($workspace) < $plan->editor_limit;
    }

    public static function editorSeatsUsed(Workspace $workspace): int
    {
        $ownerId = $workspace->account()->value('owner_id');

        $members = $workspace->members()
            ->where(function ($query): void {
                $query->where('user_workspace.is_admin', true)
                    ->orWhere('user_workspace.requires_approval', false);
            })
            ->when($ownerId, fn ($query) => $query->where('users.id', '!=', $ownerId))
            ->count();

        $pendingInvites = Invite::query()
            ->where('account_id', $workspace->account_id)
            ->whereNull('accepted_at')
            ->where(function ($query): void {
                $query->where('is_admin', true)
                    ->orWhere('requires_approval', false);
            })
            ->whereJsonContains('workspaces', $workspace->id)
            ->count();

        return $members + $pendingInvites;
    }

    public static function isEditorRole(Role $role): bool
    {
        return in_array($role, [Role::Admin, Role::Member], true);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function downgradeErrors(Account $account, Plan $targetPlan): array
    {
        $errors = [];
        $workspaceCount = $account->workspaces()->count();

        if ($workspaceCount > $targetPlan->workspace_limit) {
            $errors['plan'][] = __('billing.plan_change.workspace_limit', [
                'count' => $workspaceCount,
                'limit' => $targetPlan->workspace_limit,
            ]);
        }

        $workspacesOverEditorLimit = $account->workspaces()
            ->get()
            ->filter(fn (Workspace $workspace): bool => self::editorSeatsUsed($workspace) > $targetPlan->editor_limit);

        if ($workspacesOverEditorLimit->isNotEmpty()) {
            $errors['plan'][] = __('billing.plan_change.editor_limit', [
                'count' => $workspacesOverEditorLimit->count(),
                'limit' => $targetPlan->editor_limit,
            ]);
        }

        return $errors;
    }

    public static function assertCanDowngrade(Account $account, Plan $targetPlan): void
    {
        $errors = self::downgradeErrors($account, $targetPlan);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public static function effectivePlan(Account $account): Plan
    {
        $pendingPlan = $account->pendingPlan()->first();

        if ($pendingPlan && $account->pending_plan_effective_at?->isFuture()) {
            return $pendingPlan;
        }

        // An account without a plan (legacy rows, or a test fixture) keeps the
        // entry-tier cap of one workspace instead of inheriting a paid tier.
        return $account->plan()->first()
            ?? Plan::query()->where('slug', Slug::Anjo)->first()
            ?? Plan::query()->where('slug', Slug::default())->firstOrFail();
    }

    private static function planFor(Account $account): Plan
    {
        return self::effectivePlan($account);
    }
}
