<?php

declare(strict_types=1);

namespace App\Actions\Invite;

use App\Enums\PostHog\WorkspaceEvent;
use App\Enums\UserWorkspace\Role as WorkspaceRole;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Mail\WorkspaceInvite as WorkspaceInviteMail;
use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Models\Workspace;
use App\Services\PostHogService;
use App\Support\Billing\PlanEntitlements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CreateInvite
{
    public static function execute(Workspace $workspace, array $data): Invite
    {
        $role = WorkspaceRole::from(data_get($data, 'role')
            ?? (data_get($data, 'is_admin')
                ? WorkspaceRole::Admin->value
                : (data_get($data, 'requires_approval') ? WorkspaceRole::Viewer->value : WorkspaceRole::Member->value)));

        $invite = DB::transaction(function () use ($workspace, $data, $role): Invite {
            Account::query()->lockForUpdate()->findOrFail($workspace->account_id);
            PlanEntitlements::assertCanAddRole($workspace, $role);

            return Invite::create([
                'account_id' => $workspace->account_id,
                'invited_by' => auth()->id(),
                'email' => data_get($data, 'email'),
                'is_admin' => $role === WorkspaceRole::Admin,
                'requires_approval' => $role === WorkspaceRole::Viewer,
                'workspaces' => [$workspace->id],
            ]);
        });

        // The invitee may already have an account: their stored preference
        // wins. Otherwise fall back to the inviter's locale, then the app
        // default — never the ambient request locale.
        $invitee = User::query()->where('email', $invite->email)->first();
        $inviter = auth()->user();

        $locale = $invitee?->preferredLocale()
            ?? ($inviter instanceof User ? $inviter->preferredLocale() : config('app.locale'));

        Mail::to($invite->email)->locale($locale)->send(new WorkspaceInviteMail($invite));

        rescue(function () use ($workspace, $invite, $inviter): void {
            CaptureAccountEvent::dispatchIf(
                PostHogService::isEnabled(),
                (string) $inviter->id,
                (string) $workspace->account_id,
                WorkspaceEvent::MemberInvited,
                [
                    'is_admin' => $invite->is_admin,
                    'requires_approval' => $invite->requires_approval,
                ],
            );
        });

        return $invite;
    }
}
