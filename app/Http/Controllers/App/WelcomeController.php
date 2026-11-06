<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Enums\PostHog\WelcomeEvent;
use App\Enums\SocialAccount\Platform as SocialPlatform;
use App\Enums\User\Goal;
use App\Enums\User\Persona;
use App\Enums\User\PreviousSoftware;
use App\Enums\User\ReferralSource;
use App\Http\Controllers\Auth\Concerns\RedirectsToCheckout;
use App\Http\Requests\App\Welcome\StoreWelcomeConnectRequest;
use App\Http\Requests\App\Welcome\StoreWelcomeGoalsRequest;
use App\Http\Requests\App\Welcome\StoreWelcomePersonaRequest;
use App\Http\Requests\App\Welcome\StoreWelcomeReferralSourceRequest;
use App\Http\Requests\App\Welcome\StoreWelcomeSoftwareRequest;
use App\Http\Resources\App\SocialAccountResource;
use App\Services\PostHogService;
use App\Support\WelcomeProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Welcome/ICP flow, which runs after Checkout.
 *
 * An owner without app access is sent to `app.subscribe` (Checkout for the
 * plan picked on pricing, or pricing itself). Once the account pays or
 * trials, Processing sends the owner here: persona → goals → software →
 * referral source → connect → in-app onboarding. Nobody connects a network
 * or enters the app before paying.
 *
 * `hasAppAccess()` is the only thing that separates this controller from
 * `subscribe`: here no access means "go to subscribe", there access means
 * "come back here". Each side only redirects to the other on its own half
 * of that one check, so the two can never bounce between each other.
 */
class WelcomeController extends Controller
{
    use RedirectsToCheckout;

    public function index(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfUnavailable($request)) {
            return $redirect;
        }

        $user = $request->user();

        if ($step = WelcomeProgress::nextStepRoute($user)) {
            return redirect()->route($step);
        }

        if ($user->account->isOnboardingOpen()) {
            return redirect()->route('app.onboarding');
        }

        return redirect()->route('app.calendar');
    }

    public function persona(Request $request): InertiaResponse|RedirectResponse
    {
        if ($redirect = $this->redirectIfUnavailable($request)) {
            return $redirect;
        }

        return Inertia::render('welcome/Persona', [
            'personas' => array_map(fn (Persona $persona): string => $persona->value, Persona::cases()),
            'selected' => $request->user()->persona?->value,
        ]);
    }

    public function storePersona(StoreWelcomePersonaRequest $request, PostHogService $postHog): RedirectResponse
    {
        if ($redirect = $this->redirectIfUnavailable($request)) {
            return $redirect;
        }

        $user = $request->user();
        $persona = (string) $request->validated('persona');

        $user->update(['persona' => $persona]);

        $postHog->identify($user->id, [
            'persona' => $persona,
        ]);
        $postHog->capture(
            $user->id,
            WelcomeEvent::Persona->value,
            ['persona' => $persona],
            $user->account,
        );

        return redirect()->route('app.welcome.goals');
    }

    public function goals(Request $request): InertiaResponse|RedirectResponse
    {
        if ($redirect = $this->redirectIfStepIncomplete($request)) {
            return $redirect;
        }

        $user = $request->user();

        return Inertia::render('welcome/Goals', [
            'goals' => array_map(fn (Goal $goal): string => $goal->value, Goal::cases()),
            'selected' => $user->goals ?? [],
        ]);
    }

    public function storeGoals(StoreWelcomeGoalsRequest $request, PostHogService $postHog): RedirectResponse
    {
        if ($redirect = $this->redirectIfStepIncomplete($request)) {
            return $redirect;
        }

        $user = $request->user();
        $goals = array_values($request->validated('goals'));

        $user->update(['goals' => $goals]);

        $postHog->identify($user->id, [
            'goals' => $goals,
        ]);
        $postHog->capture(
            $user->id,
            WelcomeEvent::Goals->value,
            ['goals' => $goals],
            $user->account,
        );

        return redirect()->route('app.welcome.software');
    }

    public function software(Request $request): InertiaResponse|RedirectResponse
    {
        if ($redirect = $this->redirectIfStepIncomplete($request, requireGoals: true)) {
            return $redirect;
        }

        $user = $request->user();

        return Inertia::render('welcome/Software', [
            'software' => array_map(fn (PreviousSoftware $software): array => [
                'value' => $software->value,
                'name' => $software->brandName(),
            ], PreviousSoftware::cases()),
            'selected' => $user->previous_software?->value,
        ]);
    }

    public function storeSoftware(StoreWelcomeSoftwareRequest $request, PostHogService $postHog): RedirectResponse
    {
        if ($redirect = $this->redirectIfStepIncomplete($request, requireGoals: true)) {
            return $redirect;
        }

        $user = $request->user();
        $previousSoftware = (string) $request->validated('previous_software');

        $user->update(['previous_software' => $previousSoftware]);

        $postHog->identify($user->id, [
            'previous_software' => $previousSoftware,
        ]);
        $postHog->capture(
            $user->id,
            WelcomeEvent::Software->value,
            ['previous_software' => $previousSoftware],
            $user->account,
        );

        return redirect()->route('app.welcome.referral-source');
    }

    public function referralSource(Request $request): InertiaResponse|RedirectResponse
    {
        if ($redirect = $this->redirectIfStepIncomplete($request, requireGoals: true)) {
            return $redirect;
        }

        $user = $request->user();

        return Inertia::render('welcome/ReferralSource', [
            'sources' => array_map(fn (ReferralSource $source): string => $source->value, ReferralSource::cases()),
            'selected' => $user->referral_source?->value,
        ]);
    }

    public function storeReferralSource(
        StoreWelcomeReferralSourceRequest $request,
        PostHogService $postHog,
    ): RedirectResponse {
        if ($redirect = $this->redirectIfStepIncomplete($request, requireGoals: true)) {
            return $redirect;
        }

        $user = $request->user();
        $referralSource = (string) $request->validated('referral_source');

        $user->update(['referral_source' => $referralSource]);

        $postHog->identify($user->id, [
            'referral_source' => $referralSource,
        ]);
        $postHog->capture(
            $user->id,
            WelcomeEvent::Referral->value,
            ['referral_source' => $referralSource],
            $user->account,
        );

        return redirect()->route('app.welcome.connect');
    }

    public function connect(Request $request): InertiaResponse|RedirectResponse
    {
        if ($redirect = $this->redirectIfStepIncomplete($request, requireGoals: true, requireReferral: true)) {
            return $redirect;
        }

        $workspace = $request->user()->currentWorkspace;

        abort_unless($workspace !== null, Response::HTTP_NOT_FOUND);

        return Inertia::render('welcome/Connect', [
            'platforms' => SocialPlatform::connectionSetupOptions(),
            'accounts' => SocialAccountResource::collection(
                $workspace->socialAccounts()->orderBy('id')->get(),
            )->resolve(),
        ]);
    }

    public function storeConnect(
        StoreWelcomeConnectRequest $request,
        PostHogService $postHog,
    ): RedirectResponse {
        if ($redirect = $this->redirectIfStepIncomplete($request, requireGoals: true, requireReferral: true)) {
            return $redirect;
        }

        abort_unless($request->user()->currentWorkspace !== null, Response::HTTP_NOT_FOUND);

        $user = $request->user();
        $platforms = $request->connectedPlatforms();

        try {
            $postHog->capture(
                $user->id,
                WelcomeEvent::Connect->value,
                ['platforms' => $platforms],
                $user->account,
            );
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('app.onboarding');
    }

    /**
     * The upstream plan step sold the plan before the questionnaire was
     * moved after Checkout. Links to it still land in the right place: the
     * Checkout of the chosen plan before paying, the questionnaire after.
     */
    public function plan(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfUnavailable($request)) {
            return $redirect;
        }

        return redirect()->route('app.welcome');
    }

    public function storePlan(Request $request): RedirectResponse
    {
        return $this->plan($request);
    }

    public function subscriptionRequired(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user->account?->hasAppAccess()) {
            return redirect()->route('app.calendar');
        }

        if ($user->isAccountOwner()) {
            return $this->checkoutRedirect($request);
        }

        return Inertia::render('welcome/SubscriptionRequired', [
            'ownerName' => $user->account?->owner?->name,
        ]);
    }

    private function redirectIfStepIncomplete(
        Request $request,
        bool $requireGoals = false,
        bool $requireSoftware = false,
        bool $requireReferral = false,
    ): ?RedirectResponse {
        if ($redirect = $this->redirectIfUnavailable($request)) {
            return $redirect;
        }

        $user = $request->user();

        if (blank($user->persona)) {
            return redirect()->route('app.welcome.persona');
        }

        if ($requireGoals && ! Goal::containsCurrent($user->goals)) {
            return redirect()->route('app.welcome.goals');
        }

        if ($requireSoftware && blank($user->previous_software)) {
            return redirect()->route('app.welcome.software');
        }

        if ($requireReferral && ! $user->referral_source) {
            return redirect()->route('app.welcome.referral-source');
        }

        return null;
    }

    private function redirectIfUnavailable(Request $request): ?RedirectResponse
    {
        $user = $request->user();

        // Self-hosted installs have no Checkout and never ran Welcome.
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        if (! $user->account?->hasAppAccess()) {
            // Members can't check out — hold them on a dedicated screen.
            if (! $user->isAccountOwner()) {
                return redirect()->route('app.welcome.subscription-required');
            }

            // Grace expired: only Billing can recover the payment, exactly
            // as EnsureAccountReady allows.
            if ($user->account?->requiresPaymentRecovery()) {
                return redirect()->route('app.billing.index');
            }

            return $this->checkoutRedirect($request);
        }

        // Welcome describes the owner's business; members skip it.
        if (! $user->isAccountOwner()) {
            return redirect()->route('app.calendar');
        }

        return null;
    }
}
