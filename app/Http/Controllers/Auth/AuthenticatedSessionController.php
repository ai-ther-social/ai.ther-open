<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\Plan\Slug;
use App\Enums\User\Locale;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedInterval;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedPlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\Auth\LoginRequest;
use App\Jobs\PostHog\SyncUser;
use App\Models\Invite;
use App\Services\PostHogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    use PreservesSelectedInterval, PreservesSelectedPlan;

    /**
     * Display the login view.
     */
    public function create(Request $request): Response
    {
        if ($request->filled('plan')) {
            $this->storeSelectedPlan($request);
        }

        if ($request->filled('interval')) {
            $this->storeSelectedInterval($request);
        }

        return Inertia::render('auth/Login', [
            'locale' => Locale::DEFAULT->value,
            'status' => session('status'),
            'email' => $request->query('email'),
            'invite' => $request->query('invite'),
            'plan' => $request->query('plan'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if ($invite = Invite::fromId($request->string('invite')->toString())) {
            return redirect()->route('app.invites.show', $invite);
        }

        if ($request->filled('plan')) {
            $this->storeSelectedPlan($request);
        }

        if ($request->filled('interval')) {
            $this->storeSelectedInterval($request);
        }

        $user = $request->user();

        // The login screen's language picker: a filled locale is a deliberate
        // change and is pushed to PostHog; an empty one leaves the row alone.
        $pickedLocale = $request->string('locale')->toString();

        // A language chosen on the marketing site (the URL switch writes the
        // `locale` cookie) follows the visitor into the app on sign-in.
        if (blank($pickedLocale)) {
            $cookieLocale = $request->cookie('locale');
            $pickedLocale = is_string($cookieLocale) && array_key_exists($cookieLocale, config('languages.available'))
                ? $cookieLocale
                : '';
        }

        if (filled($pickedLocale) && $user->locale?->value !== $pickedLocale) {
            $user->update(['locale' => $pickedLocale]);

            SyncUser::dispatchIf(PostHogService::isEnabled(), (string) $user->id);
        }

        if ($this->hasSelectedPlan()
            && $user->isAccountOwner()
            && ! $user->accountOrFail()->hasAppAccess()) {
            // Same destination as signup: checkout for the plan picked on
            // pricing, never the registration form again.
            return redirect()->route('app.subscribe', array_merge(
                ['plan' => $this->selectedPlan()->value],
                $this->selectedIntervalParameter(),
            ));
        }

        return redirect()->intended(route('app.calendar'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if (! $request->boolean('register')) {
            return redirect('/');
        }

        $selectedPlan = Slug::tryFrom($request->string('plan')->toString());

        return redirect()->route('register', $selectedPlan?->isLaunchTier()
            ? ['plan' => $selectedPlan->value]
            : []);
    }
}
