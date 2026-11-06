<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\PreservesSelectedInterval;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedPlan;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    use PreservesSelectedInterval, PreservesSelectedPlan;

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        if ($request->user()->hasVerifiedEmail()) {
            $destination = $this->verifiedDestination($request);

            if ($this->shouldChooseAnnualPaymentMethod()
                && str_starts_with($destination, route('home'))) {
                $request->session()->forget('url.intended');

                return redirect()->to($destination);
            }

            return redirect()->intended($destination);
        }

        return Inertia::render('auth/VerifyEmail', [
            'status' => session('status'),
        ]);
    }

    private function verifiedDestination(Request $request): string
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

        return route('app.calendar');
    }
}
