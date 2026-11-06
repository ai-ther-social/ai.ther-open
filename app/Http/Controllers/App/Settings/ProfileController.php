<?php

declare(strict_types=1);

namespace App\Http\Controllers\App\Settings;

use App\Actions\Auth\ListActiveSessions;
use App\Actions\Auth\ListConnectedAccounts;
use App\Actions\User\DeleteUser;
use App\Actions\User\ExportUserData;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\Settings\ProfileDeleteRequest;
use App\Http\Requests\App\Settings\ProfileUpdateRequest;
use App\Jobs\PostHog\SyncUser;
use App\Services\PostHogService;
use App\Support\Auth\PasswordRequirements;
use App\Support\LocaleCookie;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/profile/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'hasPassword' => (bool) $user->password,
            'passwordRequirements' => PasswordRequirements::checklist(),
            'connectedAccounts' => ListConnectedAccounts::execute($user),
            'sessions' => ListActiveSessions::execute($user, $request->session()->getId()),
        ]);
    }

    public function exportData(Request $request): StreamedResponse
    {
        $data = ExportUserData::execute($request->user());

        return response()->streamDownload(function () use ($data): void {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }, 'personal-data-export.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        session()->flash('flash.banner', __('settings.flash.profile_updated'));
        session()->flash('flash.bannerStyle', 'success');

        return to_route('app.profile.edit');
    }

    public function uploadPhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $user = $request->user();
        $user->clearMediaCollection('avatar');
        $user->addMedia($request->file('photo'), 'avatar');
        $user->unsetRelation('media');

        session()->flash('flash.banner', __('settings.flash.photo_updated'));
        session()->flash('flash.bannerStyle', 'success');

        return back();
    }

    public function deletePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->clearMediaCollection('avatar');
        $user->unsetRelation('media');

        session()->flash('flash.banner', __('settings.flash.photo_deleted'));
        session()->flash('flash.bannerStyle', 'success');

        return back();
    }

    public function updateLanguage(Request $request): RedirectResponse
    {
        $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', array_keys(config('languages.available')))],
        ]);

        $locale = $request->string('locale')->toString();

        // The cookie drives the UI; the column drives transactional e-mails.
        // Persisting both here keeps them from drifting apart (the switcher
        // used to write only the cookie, so e-mails kept the stale locale).
        if ($user = $request->user()) {
            $user->update(['locale' => $locale]);

            SyncUser::dispatchIf(PostHogService::isEnabled(), (string) $user->id);
        }

        return LocaleCookie::attach(
            back(),
            $request,
            $locale,
        );
    }

    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        if (! DeleteUser::execute($request->user(), $request)) {
            session()->flash('flash.banner', __('settings.flash.delete_failed_billing'));
            session()->flash('flash.bannerStyle', 'danger');

            return to_route('app.profile.edit');
        }

        // The account is gone and the user is now a guest; send them to the
        // public landing rather than into the auth-protected /app.
        return redirect('/');
    }
}
