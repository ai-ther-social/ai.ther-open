<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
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
#[Description('Inspect workspaces for an account, including workspace quota vs current count, workspace owners, member lists with admin/approval flags, and pending invitations.')]
class InspectWorkspacesTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['required', 'uuid'],
        ]);

        $account = Account::query()
            ->with([
                'plan',
                'workspaces' => fn ($query) => $query->orderBy('created_at')->with(['owner', 'members']),
                'invites' => fn ($query) => $query->whereNull('accepted_at')->latest('created_at')->with('invitedBy'),
            ])
            ->find($validated['account_id']);

        if (! $account instanceof Account) {
            return Response::error('Account not found.');
        }

        return Response::structured([
            'account_id' => $account->id,
            'account_name' => $account->name,
            'workspace_limit' => $account->workspaceLimit(),
            'workspace_count' => $account->workspaces->count(),
            'can_create_workspace' => $account->canCreateWorkspace(),
            'workspaces' => $account->workspaces->map(fn (Workspace $workspace): array => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'owner' => $workspace->owner ? [
                    'id' => $workspace->owner->id,
                    'name' => $workspace->owner->name,
                    'email' => $workspace->owner->email,
                ] : null,
                'member_count' => $workspace->members->count(),
                'members' => $workspace->members->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'is_admin' => (bool) $member->pivot?->is_admin,
                    'requires_approval' => (bool) $member->pivot?->requires_approval,
                    'joined_at' => $member->pivot?->created_at ? Carbon::parse($member->pivot->created_at)->toIso8601String() : null,
                ])->values()->all(),
                'created_at' => $workspace->created_at?->toIso8601String(),
            ])->values()->all(),
            'pending_invites' => $account->invites->map(fn (Invite $invite): array => [
                'id' => $invite->id,
                'email' => $invite->email,
                'is_admin' => $invite->is_admin,
                'requires_approval' => $invite->requires_approval,
                'workspaces' => $invite->workspaces ?? [],
                'invited_by_email' => $invite->invitedBy?->email,
                'created_at' => $invite->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID to inspect workspaces and members for.')->required(),
        ];
    }
}
