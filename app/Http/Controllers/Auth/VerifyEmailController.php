<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\PreservesSelectedInterval;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedPlan;
use App\Http\Controllers\Controller;
use App\Support\WelcomeProgress;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Inertia\Inertia;
use Inertia\Response;

class VerifyEmailController extends Controller
{
    use PreservesSelectedInterval, PreservesSelectedPlan;

    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): Response
    {
        if (! $request->user()->hasVerifiedEmail() && $request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        $redirectUrl = $this->verifiedDestination($request);
        $redirectsToCheckout = str_starts_with($redirectUrl, route('app.subscribe'));
        $redirectsToPricing = str_starts_with($redirectUrl, route('home'));
        $redirectingKey = $redirectsToCheckout
            ? 'auth.email_verified.redirecting'
            : ($redirectsToPricing ? 'auth.email_verified.redirecting_to_pricing' : 'auth.email_verified.redirecting_to_app');
        $continueKey = $redirectsToCheckout
            ? 'auth.email_verified.continue'
            : ($redirectsToPricing ? 'auth.email_verified.continue_to_pricing' : 'auth.email_verified.continue_to_app');

        return Inertia::render('auth/VerifyEmail', [
            'verified' => true,
            'title' => __('auth.email_verified.title'),
            'description' => __('auth.email_verified.description'),
            'redirecting' => __($redirectingKey),
            'continue' => __($continueKey),
            'redirectUrl' => $redirectUrl,
            'delaySeconds' => 5,
        ]);
    }

    private function verifiedDestination(EmailVerificationRequest $request): string
    {
        $user = $request->user();
        $account = $user->account;

        if (! config('trypost.self_hosted')
            && $user->isAccountOwner()
            && ! $account?->hasAppAccess()) {
            if (! $this->hasSelectedPlan() || $this->shouldChooseAnnualPaymentMethod()) {
                return route('home', $this->selectedIntervalParameter());
            }

            return route('app.subscribe', array_merge(
                ['plan' => $account->plan?->slug->value],
                $this->selectedIntervalParameter(),
            ));
        }

        // A no-card trial grants access at signup, so for a new owner this is
        // the first entry after "checkout": Welcome runs, as it does for the
        // same signup through Google or GitHub.
        if (! config('trypost.self_hosted') && WelcomeProgress::isPending($user)) {
            return route('app.welcome');
        }

        return route('app.calendar', ['verified' => 1]);
    }
}
