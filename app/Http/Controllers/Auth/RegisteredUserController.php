<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\User\CreateUser;
use App\Enums\Plan\Slug;
use App\Http\Controllers\Auth\Concerns\PreservesAttributionParameters;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedInterval;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedPlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\Auth\RegisterRequest;
use App\Models\Plan;
use App\Support\Auth\PasswordRequirements;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    use PreservesAttributionParameters, PreservesSelectedInterval, PreservesSelectedPlan;

    public function create(Request $request): Response
    {
        $this->storeAttributionParameters($request);
        $requestedPlan = Slug::tryFrom($request->string('plan')->toString());
        if ($requestedPlan?->isLaunchTier()) {
            $selectedPlan = $this->storeSelectedPlan($request);
        } else {
            $this->forgetSelectedPlan();
            $selectedPlan = Slug::default();
        }

        if ($request->filled('interval')) {
            $this->storeSelectedInterval($request);
        } else {
            $this->forgetSelectedInterval();
        }

        return Inertia::render('auth/Register', [
            'email' => $request->query('email'),
            'invite' => $request->query('invite'),
            'passwordRequirements' => PasswordRequirements::checklist(),
            'annualManualCheckout' => (bool) config('trypost.billing.annual_manual_checkout'),
            'selectedPlan' => Plan::query()
                ->where('slug', $selectedPlan)
                ->firstOrFail()
                ->only(['slug', 'name', 'monthly_price_cents', 'annual_price_cents', 'annual_available']),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $attributionParameters = $this->retrieveAttributionParameters();
        $invite = $request->invite();

        if ($request->filled('interval')) {
            $this->storeSelectedInterval($request);
        }

        $user = CreateUser::execute([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'is_invite' => $invite !== null,
            'plan_slug' => $request->planSlug()->value,
            'registration_ip' => $request->ip(),
            'locale' => $request->string('locale')->toString() ?: null,
            'timezone' => $request->string('timezone')->toString() ?: null,
            'week_starts_on' => $request->string('week_starts_on')->toString() ?: null,
            'time_format' => $request->string('time_format')->toString() ?: null,
        ], $attributionParameters);

        event(new Registered($user));

        Auth::login($user);

        $request->session()->forget('pending_invite_id');

        if ($invite) {
            $this->forgetSelectedPlan();
            $this->forgetSelectedInterval();

            return redirect()->route('app.invites.show', $invite);
        }

        return redirect()->route('verification.notice');
    }
}
