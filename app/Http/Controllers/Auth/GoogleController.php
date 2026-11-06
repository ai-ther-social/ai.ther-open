<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\User\CreateUser;
use App\Enums\Auth\SocialAuthProvider;
use App\Enums\Plan\Slug;
use App\Http\Controllers\Auth\Concerns\PreservesAttributionParameters;
use App\Http\Controllers\Auth\Concerns\PreservesInvite;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedInterval;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedPlan;
use App\Http\Controllers\Auth\Concerns\PreservesSignupPreferences;
use App\Http\Controllers\Controller;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    use PreservesAttributionParameters, PreservesInvite, PreservesSelectedInterval, PreservesSelectedPlan, PreservesSignupPreferences;

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(SocialAuthProvider::Google->isEnabled(), 404);

        $this->storeAttributionParameters($request);
        $this->storeInvite($request);
        $this->storeSignupPreferences($request);
        if (Slug::tryFrom($request->string('plan')->toString())?->isLaunchTier()) {
            $this->storeSelectedPlan($request);
        } else {
            $this->forgetSelectedPlan();
        }

        if ($request->filled('interval')) {
            $this->storeSelectedInterval($request);
        } else {
            $this->forgetSelectedInterval();
        }

        return Socialite::driver('google-auth')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google-auth')->user();
        } catch (\Exception) {
            return redirect()->route('login');
        }

        // `guest` middleware gates login/signup; `auth` gates the settings connect flow.
        if (Auth::check()) {
            return $this->connectToCurrentUser(Auth::user(), $googleUser->getId());
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            return $this->loginExistingUser($user, $googleUser->getId());
        }

        return $this->registerNewUser($googleUser);
    }

    private function connectToCurrentUser(User $user, string $googleId): RedirectResponse
    {
        $existing = User::where('google_id', $googleId)
            ->where('id', '!=', $user->id)
            ->first();

        if ($existing) {
            return redirect()->route('app.profile.edit', ['tab' => 'login'])
                ->with('flash.error', __('settings.profile.providers.flash_already_linked', ['provider' => 'Google']));
        }

        if ($user->google_id !== $googleId) {
            $user->update(['google_id' => $googleId]);
        }

        return redirect()->route('app.profile.edit', ['tab' => 'login'])
            ->with('flash.success', __('settings.profile.providers.flash_connected', ['provider' => 'Google']));
    }

    private function loginExistingUser(User $user, string $googleId): RedirectResponse
    {
        if (! $user->google_id) {
            $user->update(['google_id' => $googleId]);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        $this->retrieveAttributionParameters();
        $this->retrieveSignupPreferences();

        if ($invite = Invite::fromId($this->retrieveInvite())) {
            return redirect()->route('app.invites.show', $invite);
        }

        if ($this->hasSelectedPlan()
            && $user->isAccountOwner()
            && ! $user->accountOrFail()->hasAppAccess()) {
            // Same destination as e-mail sign-in: checkout for the plan
            // picked on pricing, never the registration form again.
            return redirect()->route('app.subscribe', array_merge(
                ['plan' => $this->selectedPlan()->value],
                $this->selectedIntervalParameter(),
            ));
        }

        // A login started from a protected page returns there, not to the app root.
        return redirect()->intended(route('app.home'));
    }

    private function registerNewUser(\Laravel\Socialite\Contracts\User $googleUser): RedirectResponse
    {
        $invite = $this->resolveInviteForRegistration();

        if ($redirect = $this->inviteEmailMismatchRedirect($invite, $googleUser->getEmail())) {
            return $redirect;
        }

        $attributionParameters = $this->retrieveAttributionParameters();
        $preferences = $this->retrieveSignupPreferences();

        $user = CreateUser::execute([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'email_verified_at' => now(),
            'is_invite' => $invite !== null,
            'plan_slug' => $this->selectedPlan()->value,
            'registration_ip' => request()->ip(),
            'locale' => data_get($preferences, 'locale'),
            'timezone' => data_get($preferences, 'timezone'),
            'week_starts_on' => data_get($preferences, 'week_starts_on'),
            'time_format' => data_get($preferences, 'time_format'),
        ], $attributionParameters);

        event(new Registered($user));

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        if ($invite) {
            $this->forgetSelectedPlan();
            $this->forgetSelectedInterval();

            return redirect()->route('app.invites.show', $invite);
        }

        // A no-card trial already grants access at signup: go straight into
        // the app (Welcome will run), not through Checkout again.
        if ($user->accountOrFail()->hasAppAccess()) {
            $this->forgetSelectedPlan();
            $this->forgetSelectedInterval();

            return redirect()->route('app.welcome');
        }

        $selectedPlan = $this->hasSelectedPlan() ? $this->selectedPlan() : null;
        $subscribeParameters = array_merge(
            $selectedPlan ? ['plan' => $selectedPlan->value] : [],
            $this->selectedIntervalParameter(),
        );
        $chooseAnnualPaymentMethod = $this->shouldChooseAnnualPaymentMethod();

        $this->forgetSelectedPlan();
        $this->forgetSelectedInterval();

        if (config('trypost.self_hosted')) {
            return redirect()->route('app.home');
        }

        return $selectedPlan && ! $chooseAnnualPaymentMethod
            ? redirect()->route('app.subscribe', $subscribeParameters)
            : redirect()->route('home', $subscribeParameters);
    }
}
