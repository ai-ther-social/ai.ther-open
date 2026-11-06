<?php

declare(strict_types=1);

namespace App\Http\Middleware\App;

use App\Actions\AccessToken\HasConnectedMcpClient;
use App\Actions\Changelog\BuildChangelogProps;
use App\Actions\Onboarding\ResolveOnboardingStatus;
use App\Enums\Auth\SocialAuthProvider;
use App\Enums\Media\Source as MediaSource;
use App\Enums\Media\Type as MediaType;
use App\Enums\PostPlatform\ContentType;
use App\Enums\SocialAccount\Platform as SocialPlatform;
use App\Enums\User\ReferralSource;
use App\Http\Resources\App\HandleInertiaRequests\AuthAccountResource;
use App\Http\Resources\App\HandleInertiaRequests\AuthPlanResource;
use App\Http\Resources\App\HandleInertiaRequests\AuthUserResource;
use App\Http\Resources\App\HandleInertiaRequests\AuthWorkspaceResource;
use App\Http\Resources\App\HandleInertiaRequests\ComposerResource;
use App\Http\Resources\App\HandleInertiaRequests\SidebarChannelResource;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\PublicationCreditCost;
use App\Support\HeicConverter;
use App\Support\LinkTlds;
use App\Support\Security\BotGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\DeferProp;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $account = $user?->account;
        $isSelfHosted = (bool) config('trypost.self_hosted');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => fn (): array => [
                'user' => $user ? AuthUserResource::make($user) : null,
                'currentWorkspace' => $user?->currentWorkspace
                    ? AuthWorkspaceResource::make($user->currentWorkspace->loadMissing('media'), $user)
                    : null,
                'workspaces' => $user
                    ? $user->workspaces()->with('media')->get()->map(fn (Workspace $workspace): array => AuthWorkspaceResource::summary($workspace))
                    : [],
                'account' => $account ? AuthAccountResource::make($account) : null,
                'plan' => $account && $account->plan ? AuthPlanResource::make($account, $account->plan) : null,
                'hasActiveSubscription' => $account ? $account->hasActiveSubscription() : false,
                'subscriptionPaymentIssue' => $account ? $account->hasPaymentIssue() : false,
                'paymentGraceEndsAt' => $account?->paymentGraceEndsAt(),
                'paymentGraceDays' => max(0, (int) config('trypost.billing.payment_grace_days', 3)),
                'canManageBilling' => $user?->isAccountOwner() ?? false,
            ],
            // Token assinado que os formulários públicos devolvem junto do
            // envio (honeypot/tempo — veja BotGuard).
            'botToken' => BotGuard::token(),
            'channels' => fn (): array => $user?->currentWorkspace
                ? SidebarChannelResource::collection($user->currentWorkspace)
                : [],
            'referralSources' => fn (): ?array => $this->showsReferralSources($user, $account, $isSelfHosted)
                ? array_map(fn (ReferralSource $source): string => $source->value, ReferralSource::cases())
                : null,
            'mcpPrompt' => fn (): ?array => $this->mcpPrompt($user),
            ...($user ? BuildChangelogProps::execute($user) : []),
            'usage' => $account && ! $isSelfHosted ? $account->usage() : null,
            'features' => $account && ! $isSelfHosted ? $account->featureLimits() : null,
            'onboardingProgress' => $this->onboardingProgress($request, $user),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => $request->session()->get('flash', []),
            'applicationUrl' => config('app.url'),
            'sourceUrl' => config('app.source_url'),
            'env' => config('app.env'),
            'locale' => app()->getLocale(),
            'aiEnabled' => filled(config('ai.providers.'.config('ai.default').'.key')),
            'selfHosted' => $isSelfHosted,
            'allowMultipleSocialAccounts' => (bool) config('trypost.allow_multiple_social_accounts'),
            // Which networks bill credits is a backend rule; the frontend reads
            // it instead of naming a network so a new tariff needs no UI change.
            'publicationCreditPlatforms' => app(PublicationCreditCost::class)->billablePlatforms(),
            'googleAuthEnabled' => SocialAuthProvider::Google->isEnabled(),
            'githubAuthEnabled' => SocialAuthProvider::GitHub->isEnabled(),
        ];
    }

    /**
     * @return array<string, callable>
     */
    public function shareOnce(Request $request): array
    {
        $user = $request->user();
        $workspace = $user?->currentWorkspace;

        return [
            ...parent::shareOnce($request),
            'connectablePlatforms' => fn (): array => SocialPlatform::connectableOptions(),
            'legal' => fn (): array => [
                'terms' => (string) config('trypost.legal.terms_url'),
                'privacy' => (string) config('trypost.legal.privacy_url'),
                'source' => route('legal.source'),
                'license' => route('legal.license'),
            ],
            'languages' => fn (): array => collect(config('languages.available'))->map(fn ($name, $code): array => [
                'code' => $code,
                'name' => $name,
            ])->values()->all(),
            'contentTypeMediaRules' => fn (): array => ContentType::mediaRulesForFrontend(),
            'defaultCropPresets' => fn (): array => ContentType::defaultCropPresets(),
            ...(filled($user) ? [
                'mediaSources' => fn (): array => ['menu' => MediaSource::menu()],
                'mediaUploadLimits' => fn (): array => [
                    'max_bytes' => [
                        MediaType::Image->value => MediaType::Image->maxSizeInBytes(),
                        MediaType::Video->value => MediaType::Video->maxSizeInBytes(),
                        MediaType::Document->value => MediaType::Document->maxSizeInBytes(),
                    ],
                    'extensions' => [
                        MediaType::Image->value => MediaType::Image->extensions(),
                        MediaType::Video->value => MediaType::Video->extensions(),
                        MediaType::Document->value => MediaType::Document->extensions(),
                    ],
                    'upload_retention_hours' => (int) config('trypost.media.upload_retention_hours'),
                    'heic' => HeicConverter::available(),
                ],
            ] : []),
            ...(filled($workspace) ? ['composer' => ComposerResource::once($workspace)] : []),
            ...(filled($user) && config('trypost.platforms.x.defuse_links') ? ['xLinkTlds' => fn (): array => LinkTlds::all()] : []),
        ];
    }

    /**
     * Defer step queries for mid-activation owners; everyone else gets false inline.
     *
     * Never defer on Passport consent *views*: Inertia deferred props re-request the
     * same URL, Passport rotates `authToken` on every authorize hit, and approve then
     * fails with InvalidAuthTokenException against the stale token still on the page.
     *
     * Social OAuth popup close pages set `onboardingProgress` to false in
     * `SocialController::popupCallback()` so a deferred reload does not re-hit the
     * select route after the connect session was cleared.
     */
    private function onboardingProgress(Request $request, ?User $user): DeferProp|false
    {
        if ($this->isPassportConsentViewRequest($request)) {
            return false;
        }

        $onboarding = app(ResolveOnboardingStatus::class);

        return $user && $onboarding->canShowProgress($user)
            ? Inertia::defer(fn (): array|false => $onboarding->sidebarProgress($user))
            : false;
    }

    /**
     * Exact GET consent-view route names only — not approve/deny, and not wildcards
     * like passport.authorizations.* (those would suppress defer on POST approve too,
     * which is unnecessary and easy to misread as "all OAuth").
     */
    private function isPassportConsentViewRequest(Request $request): bool
    {
        return $request->routeIs(
            'passport.authorizations.authorize',
            'passport.device.authorizations.authorize',
        );
    }

    public static function referralSourcesCacheKey(User $user): string
    {
        return "referral-sources.{$user->id}";
    }

    public static function mcpPromptCacheKey(User $user, Workspace $workspace): string
    {
        return "mcp-connected.{$user->id}.{$workspace->id}";
    }

    /**
     * The card inviting the user to connect an AI, with the MCP URL its steps
     * show, while their workspace can use the app and has no AI of theirs
     * connected; null otherwise. Only the connection is cached, so the card
     * shows as soon as the account gets app access, and a connection made from
     * the card forgets the cache. Dismissing the card is kept in the browser.
     *
     * @return array{mcp_url: string}|null
     */
    private function mcpPrompt(?User $user): ?array
    {
        $workspace = $user?->currentWorkspace;

        if (blank($workspace) || $workspace->account?->hasAppAccess() !== true) {
            return null;
        }

        $connected = Cache::remember(
            self::mcpPromptCacheKey($user, $workspace),
            now()->addMinutes(5),
            fn (): bool => HasConnectedMcpClient::execute($user, $workspace),
        );

        if ($connected) {
            return null;
        }

        return ['mcp_url' => route('mcp.trypost')];
    }

    private function showsReferralSources(?User $user, ?Account $account, bool $isSelfHosted): bool
    {
        if (blank($user) || $isSelfHosted || $account?->hasAppAccess() !== true) {
            return false;
        }

        return Cache::remember(
            self::referralSourcesCacheKey($user),
            now()->addMinutes(5),
            fn (): bool => blank($user->getRawOriginal('referral_source'))
                && $user->created_at?->lte(now()->subHour()) === true,
        );
    }
}
