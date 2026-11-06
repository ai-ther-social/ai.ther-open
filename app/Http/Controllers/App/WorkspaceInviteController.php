<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\AccessToken\RevokeWorkspaceApiKeys;
use App\Actions\Invite\CreateInvite;
use App\Actions\Invite\DeleteInvite;
use App\Actions\Invite\RemoveMember;
use App\Enums\UserWorkspace\Role as WorkspaceRole;
use App\Http\Requests\App\Invite\StoreWorkspaceInviteRequest;
use App\Http\Requests\App\Invite\UpdateWorkspaceMemberRequest;
use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Support\Billing\PlanEntitlements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceInviteController extends Controller
{
    public function index(Request $request): InertiaResponse|RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('manageTeam', $workspace);
        $editorLimit = PlanEntitlements::effectivePlan(
            $workspace->account()->firstOrFail()
        )->editor_limit;
        $editorSeatsUsed = PlanEntitlements::editorSeatsUsed($workspace);

        return Inertia::render('settings/workspace/Members', [
            'workspace' => $workspace,
            'invites' => $workspace->invites()
                ->latest()
                ->get()
                ->map(fn ($invite): array => [
                    'id' => $invite->id,
                    'email' => $invite->email,
                    'role' => match (true) {
                        (bool) $invite->is_admin => WorkspaceRole::Admin->value,
                        (bool) $invite->requires_approval => WorkspaceRole::Viewer->value,
                        default => WorkspaceRole::Member->value,
                    },
                ]),
            'members' => $workspace->members()
                ->get()
                ->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'photo_url' => $member->photo_url,
                    'is_admin' => (bool) $member->pivot->is_admin,
                    'requires_approval' => (bool) $member->pivot->requires_approval,
                    // The legacy `role` label the members table renders.
                    'role' => match (true) {
                        (bool) $member->pivot->is_admin => WorkspaceRole::Admin->value,
                        (bool) $member->pivot->requires_approval => WorkspaceRole::Viewer->value,
                        default => WorkspaceRole::Member->value,
                    },
                ]),
            'owner' => [
                'id' => $workspace->account?->owner?->id,
                'name' => $workspace->account?->owner?->name,
                'email' => $workspace->account?->owner?->email,
            ],
            'roles' => collect(WorkspaceRole::cases())
                ->map(fn ($role) => [
                    'value' => $role->value,
                    'label' => $role->label(),
                ])->values(),
            'editorSeatsUsed' => $editorSeatsUsed,
            'editorLimit' => $editorLimit,
            'editorLimitReached' => ! config('trypost.self_hosted')
                && $editorSeatsUsed >= $editorLimit,
        ]);
    }

    public function store(StoreWorkspaceInviteRequest $request): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('inviteMember', $workspace);

        $existingInvite = $workspace->invites()
            ->forEmail($request->email)
            ->first();

        if ($existingInvite) {
            return back()->withErrors([
                'email' => __('settings.members.errors.invite_exists'),
            ]);
        }

        // Accounts are closed: a user always belongs to exactly one account.
        // Block invites to an email already registered, or two accounts would
        // hold the same person. Employees use a dedicated work email instead.
        if (User::query()->whereLike('email', addcslashes($request->email, '%_\\'))->exists()) {
            return back()->withErrors([
                'email' => __('settings.members.errors.email_belongs_to_account'),
            ]);
        }

        CreateInvite::execute($workspace, [...$request->validated(), ...$request->memberAccess()]);

        session()->flash('flash.banner', __('settings.members.flash.invite_sent'));
        session()->flash('flash.bannerStyle', 'success');

        return back();
    }

    public function destroy(Request $request, Invite $invite): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('manageTeam', $workspace);

        if ($invite->account_id !== $workspace->account_id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        DeleteInvite::execute($invite);

        session()->flash('flash.banner', __('settings.members.flash.invite_deleted'));
        session()->flash('flash.bannerStyle', 'success');

        return back();
    }

    public function removeMember(Request $request, string $userId): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('manageTeam', $workspace);

        if ($userId === $request->user()->id) {
            return back()->withErrors(['member' => __('settings.members.errors.cannot_remove_self')]);
        }

        if ($userId === $workspace->account?->owner_id) {
            return back()->withErrors(['member' => __('settings.members.errors.cannot_remove_owner')]);
        }

        RemoveMember::execute($workspace, $userId);

        session()->flash('flash.banner', __('settings.members.flash.member_removed'));
        session()->flash('flash.bannerStyle', 'success');

        return back();
    }

    public function updateMember(UpdateWorkspaceMemberRequest $request, string $userId): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        if ($userId === $request->user()->id) {
            return back()->withErrors(['is_admin' => __('settings.members.errors.cannot_change_own_access')]);
        }

        if ($userId === $workspace->account?->owner_id) {
            return back()->withErrors(['is_admin' => __('settings.members.errors.cannot_change_owner_access')]);
        }

        $workspace->members()->findOrFail($userId);

        $access = $request->memberAccess();
        $role = $access['is_admin']
            ? WorkspaceRole::Admin
            : ($access['requires_approval'] ? WorkspaceRole::Viewer : WorkspaceRole::Member);

        DB::transaction(function () use ($workspace, $userId, $role, $access): void {
            Account::query()->lockForUpdate()->findOrFail($workspace->account_id);

            // Promoting a viewer to an editor consumes a seat; keep the plan
            // limit the fork enforced on the old `role` column.
            PlanEntitlements::assertCanAddRole($workspace, $role);

            $workspace->members()->updateExistingPivot($userId, $access);
        });

        RevokeWorkspaceApiKeys::forUserUnlessAdmin($userId, $workspace, $access['is_admin']);

        return back();
    }
}
