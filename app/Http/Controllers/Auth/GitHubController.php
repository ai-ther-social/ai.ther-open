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

class GitHubController extends Controller
{
    use PreservesAttributionParameters, PreservesInvite, PreservesSelectedInterval, PreservesSelectedPlan, PreservesSignupPreferences;

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(SocialAuthProvider::GitHub->isEnabled(), 404);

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

        return Socialite::driver('github')
            ->scopes(['read:user', 'user:email'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $githubUser = Socialite::driver('github')->user();
        } catch (\Exception) {
            return redirect()->route('login');
        }

        // `guest` middleware gates login/signup; `auth` gates the settings connect flow.
        if (Auth::check()) {
            return $this->connectToCurrentUser(Auth::user(), (string) $githubUser->getId());
        }

        $user = User::where('github_id', (string) $githubUser->getId())
            ->when($githubUser->getEmail(), fn ($query, $email) => $query->orWhere('email', $email))
            ->first();

        if ($user) {
            return $this->loginExistingUser($user, (string) $githubUser->getId());
        }

        if (! $githubUser->getEmail()) {
            return redirect()->route('login')->withErrors([
                'email' => __('auth.github_email_unavailable'),
            ]);
        }

        return $this->registerNewUser($githubUser);
    }

    private function connectToCurrentUser(User $user, string $githubId): RedirectResponse
    {
        $existing = User::where('github_id', $githubId)
            ->where('id', '!=', $user->id)
            ->first();

        if ($existing) {
            return redirect()->route('app.profile.edit', ['tab' => 'login'])
                ->with('flash.error', __('settings.profile.providers.flash_already_linked', ['provider' => 'GitHub']));
        }

        if ($user->github_id !== $githubId) {
            $user->update(['github_id' => $githubId]);
        }

        return redirect()->route('app.profile.edit', ['tab' => 'login'])
            ->with('flash.success', __('settings.profile.providers.flash_connected', ['provider' => 'GitHub']));
    }

    private function loginExistingUser(User $user, string $githubId): RedirectResponse
    {
        if (! $user->github_id) {
            $user->update(['github_id' => $githubId]);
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

    private function registerNewUser(\Laravel\Socialite\Contracts\User $githubUser): RedirectResponse
    {
        $invite = $this->resolveInviteForRegistration();

        if ($redirect = $this->inviteEmailMismatchRedirect($invite, $githubUser->getEmail())) {
            return $redirect;
        }

        $attributionParameters = $this->retrieveAttributionParameters();
        $preferences = $this->retrieveSignupPreferences();

        $user = CreateUser::execute([
            'name' => $githubUser->getName() ?? $githubUser->getNickname() ?? explode('@', $githubUser->getEmail())[0],
            'email' => $githubUser->getEmail(),
            'github_id' => (string) $githubUser->getId(),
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
