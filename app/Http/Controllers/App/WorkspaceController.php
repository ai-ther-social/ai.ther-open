<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Workspace\CreateWorkspace;
use App\Actions\Workspace\DeleteWorkspace;
use App\Enums\Workspace\BrandFont;
use App\Enums\Workspace\BrandVoiceTrait;
use App\Enums\Workspace\ContentLanguage;
use App\Enums\Workspace\ImageStyle;
use App\Http\Requests\App\Workspace\StoreWorkspaceRequest;
use App\Http\Requests\App\Workspace\UpdateWorkspaceRequest;
use App\Jobs\PostHog\TrackWorkspaceLimitHit;
use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Models\Workspace;
use App\Services\PostHogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $workspaces = $user->accountWorkspaces()
            ->with('media')
            ->withCount(['socialAccounts', 'posts'])
            ->latest()
            ->get();

        return Inertia::render('workspaces/Index', [
            'workspaces' => $workspaces,
            'currentWorkspaceId' => $user->current_workspace_id,
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $this->authorize('create', Workspace::class);

        if ($redirect = $this->denyAdditionalWorkspaceWithoutSubscription($request->user())) {
            return $redirect;
        }

        // Without a current workspace the guard has nowhere to bounce the user
        // back to, so the page still renders instead of looping.
        if ($request->user()->current_workspace_id !== null && $request->user()->atWorkspaceLimit()) {
            rescue(function () use ($request): void {
                TrackWorkspaceLimitHit::dispatchIf(
                    PostHogService::isEnabled(),
                    (string) $request->user()->id,
                    $request->user()->account?->plan?->slug->value,
                    $request->user()->account?->workspaceLimit(),
                    now(),
                );
            });

            return redirect()->route('app.workspaces.index')
                ->with('flash.error', __('workspaces.limit_reached'));
        }

        return Inertia::render('workspaces/Create', [
            'availableFonts' => BrandFont::values(),
            'availableImageStyles' => ImageStyle::values(),
            'availableVoiceTraits' => BrandVoiceTrait::grouped(),
            'availableContentLanguages' => ContentLanguage::options(),
        ]);
    }

    /**
     * Block creating a paid additional workspace without an active subscription.
     * Guards both the form (`create`) and the write (`store`) so a direct POST
     * can't bootstrap a second billable workspace — which would also inflate the
     * checkout quantity before the first subscription exists.
     */
    private function denyAdditionalWorkspaceWithoutSubscription(User $user): ?RedirectResponse
    {
        // An invited member joins exactly one account via the invite. Creating a
        // workspace on their empty invite-signup shell would leave it non-empty
        // and billable after accept abandons it — send them back to the invite.
        if (Invite::query()->forEmail($user->email)->whereNull('accepted_at')->exists()) {
            abort(403);
        }

        if (! config('trypost.self_hosted')
            && $user->ownedWorkspacesCount() > 0
            && ! $user->account?->hasActiveSubscription()) {
            return redirect()->route('app.billing.index')
                ->with('message', 'Subscribe to create more workspaces.');
        }

        return null;
    }

    public function store(StoreWorkspaceRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($redirect = $this->denyAdditionalWorkspaceWithoutSubscription($user)) {
            return $redirect;
        }

        $limitReached = false;

        $redirect = DB::transaction(function () use ($user, $request, &$limitReached): ?RedirectResponse {
            Account::query()->whereKey($user->account_id)->lockForUpdate()->first();

            if ($redirect = $this->denyAdditionalWorkspaceWithoutSubscription($user)) {
                return $redirect;
            }

            if ($user->atWorkspaceLimit()) {
                $limitReached = true;

                return redirect()->route('app.workspaces.index')
                    ->with('flash.error', __('workspaces.limit_reached'));
            }

            CreateWorkspace::execute($user, $request->validated());

            return null;
        });

        if ($redirect) {
            rescue(function () use ($user, $limitReached): void {
                TrackWorkspaceLimitHit::dispatchIf(
                    PostHogService::isEnabled() && $limitReached,
                    (string) $user->id,
                    $user->account?->plan?->slug->value,
                    $user->account?->workspaceLimit(),
                    now(),
                );
            });

            return $redirect;
        }

        return redirect()->route('app.posts.index')
            ->with('success', __('workspaces.create.success'));
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        $user = $request->user();

        $this->authorize('view', $workspace);

        if (! $user->belongsToWorkspace($workspace)) {
            abort(403);
        }

        $user->switchWorkspace($workspace);

        return redirect()->route('app.calendar');
    }

    public function settings(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('update', $workspace);

        return Inertia::render('settings/workspace/Workspace', [
            'workspace' => $workspace,
            'isOnlyWorkspace' => ! config('trypost.self_hosted')
                && $workspace->account->workspaces()->count() <= 1,
            'otherMemberCount' => $workspace->members()
                ->where('users.id', '!=', $user->id)
                ->whereDoesntHave(
                    'workspaces',
                    fn ($query) => $query
                        ->where('workspaces.account_id', $workspace->account_id)
                        ->where('workspaces.id', '!=', $workspace->id),
                )
                ->count(),
        ]);
    }

    public function brandSettings(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('update', $workspace);

        return Inertia::render('settings/workspace/Brand', [
            'workspace' => $workspace,
            'availableFonts' => BrandFont::values(),
            'availableImageStyles' => ImageStyle::values(),
            'availableVoiceTraits' => BrandVoiceTrait::grouped(),
            'availableContentLanguages' => ContentLanguage::options(),
        ]);
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        $this->authorize('update', $workspace);

        $request->validate([
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $workspace->clearMediaCollection('logo');
        $workspace->addMedia($request->file('photo'), 'logo');
        $workspace->unsetRelation('media');

        return back()->with('flash.success', __('settings.flash.logo_updated'));
    }

    public function deleteLogo(Request $request): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace;

        $this->authorize('update', $workspace);

        $workspace->clearMediaCollection('logo');
        $workspace->unsetRelation('media');

        return back()->with('flash.success', __('settings.flash.logo_deleted'));
    }

    public function updateSettings(UpdateWorkspaceRequest $request): RedirectResponse
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        if (! $workspace) {
            return redirect()->route('app.workspaces.create');
        }

        $this->authorize('update', $workspace);

        $workspace->update($request->validated());

        return back()->with('flash.success', __('settings.flash.workspace_updated'));
    }

    public function destroy(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('delete', $workspace);

        if (! DeleteWorkspace::execute($workspace)) {
            return back()->with('flash.error', __('workspaces.cannot_delete_last'));
        }

        $request->user()->refresh();

        // No current left (self-hosted last delete / no fallback) — go to create
        // so EnsureHasWorkspace cannot bounce and drop the flash.
        if (! $request->user()->current_workspace_id) {
            return redirect()->route('app.workspaces.create')
                ->with('flash.success', __('workspaces.flash.deleted'));
        }

        // Fallback workspace already set — back into the app, not the picker.
        return redirect()->route('app.calendar')
            ->with('flash.success', __('workspaces.flash.deleted'));
    }
}
