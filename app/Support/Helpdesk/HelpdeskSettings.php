<?php

declare(strict_types=1);

namespace App\Support\Helpdesk;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final readonly class HelpdeskSettings
{
    public const string SETTING_KEY = 'helpdesk_widget';

    public const string PROVIDER_CRISP = 'crisp';

    public const string PROVIDER_CHATWOOT = 'chatwoot';

    public const string PROVIDER_INTERCOM = 'intercom';

    public const string PROVIDER_TAWK = 'tawk';

    public const string PROVIDER_WIRED_SUPPORT = 'wired_support';

    public const string PROVIDER_CUSTOM_URL = 'custom_url';

    public const string WIRED_SUPPORT_DEFAULT_BASE_URL = 'https://support.wired.rs';

    /**
     * @var list<string>
     */
    public const array PROVIDERS = [
        self::PROVIDER_CRISP,
        self::PROVIDER_CHATWOOT,
        self::PROVIDER_INTERCOM,
        self::PROVIDER_TAWK,
        self::PROVIDER_WIRED_SUPPORT,
        self::PROVIDER_CUSTOM_URL,
    ];

    public function __construct(
        public bool $enabled = false,
        public string $provider = self::PROVIDER_CRISP,
        public ?string $websiteId = null,
        public ?string $baseUrl = null,
        public ?string $customUrl = null,
        public bool $hideDefaultLauncher = false,
    ) {}

    public static function current(): self
    {
        try {
            $raw = AppSetting::getValue(self::SETTING_KEY);
        } catch (QueryException) {
            return new self;
        }

        if (! is_array($raw)) {
            return new self;
        }

        return self::fromStorage($raw);
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function save(array $input): self
    {
        $normalized = self::normalizeInput($input);

        $validator = Validator::make($normalized, self::validationRules($normalized));

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($normalized): void {
            $enabled = (bool) ($normalized['enabled'] ?? false);
            $provider = is_string($normalized['provider'] ?? null) ? $normalized['provider'] : '';

            if (! in_array($provider, self::PROVIDERS, true)) {
                return;
            }

            $websiteId = self::trimNullableString($normalized['websiteId'] ?? null);
            $baseUrl = self::trimNullableString($normalized['baseUrl'] ?? null);
            $customUrl = self::trimNullableString($normalized['customUrl'] ?? null);

            if ($websiteId !== null && $provider !== self::PROVIDER_CUSTOM_URL && self::sanitizeWebsiteId($websiteId, $provider) === null) {
                $validator->errors()->add('websiteId', self::websiteIdErrorMessage($provider));
            }

            if ($baseUrl !== null && self::sanitizeHttpsUrl($baseUrl, false) === null) {
                $validator->errors()->add('baseUrl', 'The base URL must be a valid https:// URL without credentials, query parameters, or fragments.');
            }

            if ($customUrl !== null && self::sanitizeHttpsUrl($customUrl, true) === null) {
                $validator->errors()->add('customUrl', 'The custom support URL must be a valid https:// URL.');
            }

            if (! $enabled) {
                return;
            }

            if ($provider === self::PROVIDER_CUSTOM_URL) {
                if ($customUrl === null) {
                    $validator->errors()->add('customUrl', 'A valid https:// custom support URL is required when custom URL mode is enabled.');
                }

                return;
            }

            if ($websiteId === null) {
                $validator->errors()->add('websiteId', 'A valid website or widget ID is required when the helpdesk widget is enabled.');
            }

            if ($provider === self::PROVIDER_CHATWOOT && $baseUrl === null) {
                $validator->errors()->add('baseUrl', 'A valid https:// Chatwoot base URL is required when Chatwoot is enabled.');
            }
        });

        $validator->validate();

        $provider = (string) $normalized['provider'];
        $rawBaseUrl = self::trimNullableString($normalized['baseUrl'] ?? null);
        $resolvedBaseUrl = match ($provider) {
            self::PROVIDER_CHATWOOT => self::sanitizeHttpsUrl($rawBaseUrl, false),
            self::PROVIDER_WIRED_SUPPORT => self::sanitizeHttpsUrl($rawBaseUrl ?? self::WIRED_SUPPORT_DEFAULT_BASE_URL, false),
            default => null,
        };

        $settings = new self(
            enabled: (bool) $normalized['enabled'],
            provider: $provider,
            websiteId: $provider === self::PROVIDER_CUSTOM_URL
                ? null
                : self::sanitizeWebsiteId(self::trimNullableString($normalized['websiteId'] ?? null), $provider),
            baseUrl: $resolvedBaseUrl,
            customUrl: $provider === self::PROVIDER_CUSTOM_URL
                ? self::sanitizeHttpsUrl(self::trimNullableString($normalized['customUrl'] ?? null), true)
                : null,
            hideDefaultLauncher: (bool) ($normalized['hideDefaultLauncher'] ?? false),
        );

        AppSetting::setValue(self::SETTING_KEY, $settings->toArray());

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function validationRules(array $input = []): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'provider' => ['required', 'string', Rule::in(self::PROVIDERS)],
            'websiteId' => ['nullable', 'string', 'max:128'],
            'baseUrl' => ['nullable', 'string', 'max:255'],
            'customUrl' => ['nullable', 'string', 'max:512'],
            'hideDefaultLauncher' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Public, non-secret widget configuration safe to share with Inertia pages.
     *
     * @return array{
     *     enabled: bool,
     *     provider: string|null,
     *     customUrl: string|null,
     *     hideDefaultLauncher: bool,
     * }
     */
    public static function publicConfig(): array
    {
        $settings = self::current();

        if (! $settings->isActive()) {
            return [
                'enabled' => false,
                'provider' => null,
                'customUrl' => null,
                'hideDefaultLauncher' => false,
            ];
        }

        return [
            'enabled' => true,
            'provider' => $settings->provider,
            'customUrl' => $settings->provider === self::PROVIDER_CUSTOM_URL ? $settings->customUrl : null,
            'hideDefaultLauncher' => $settings->hideDefaultLauncher,
        ];
    }

    public function isConfigured(): bool
    {
        return match ($this->provider) {
            self::PROVIDER_CRISP,
            self::PROVIDER_INTERCOM,
            self::PROVIDER_TAWK => $this->websiteId !== null,
            self::PROVIDER_CHATWOOT,
            self::PROVIDER_WIRED_SUPPORT => $this->websiteId !== null && $this->baseUrl !== null,
            self::PROVIDER_CUSTOM_URL => $this->customUrl !== null,
            default => false,
        };
    }

    public static function isWiredSupportSecretConfigured(): bool
    {
        return filled(config('trypost.helpdesk.wired_support_hmac_secret'));
    }

    /**
     * Build the signed initialization payload for Wired Support, or null when inactive/unauthenticated.
     *
     * @return array{
     *     publicKey: string,
     *     userId: string,
     *     email: string,
     *     name: string,
     *     metadata: array{
     *         account_id: string|null,
     *         workspace_id: string|null,
     *         plan: string|null,
     *         locale: string,
     *     },
     *     timestamp: int,
     *     signature: string,
     *     baseUrl: string,
     *     hideLauncher: bool,
     *     theme: array{
     *         accentColor: string,
     *         backgroundColor: string,
     *         surfaceColor: string,
     *         textColor: string,
     *         mutedTextColor: string,
     *         borderColor: string,
     *         headerBg: string,
     *         headerText: string,
     *         borderRadius: string,
     *         brandName: string,
     *     },
     * }|null
     */
    public function wiredSupportInitPayload(?User $user, ?int $timestamp = null): ?array
    {
        if (! $this->enabled || $this->provider !== self::PROVIDER_WIRED_SUPPORT || $user === null || $this->websiteId === null || $this->baseUrl === null) {
            return null;
        }

        $secret = (string) config('trypost.helpdesk.wired_support_hmac_secret', '');

        if ($secret === '') {
            return null;
        }

        $ts = $timestamp ?? time();
        $uid = (string) $user->id;
        $email = (string) $user->email;
        $name = (string) ($user->name ?? '');
        $sig = hash_hmac('sha256', "{$this->websiteId}:{$uid}:{$email}:{$ts}", $secret);

        $accountId = $user->account_id ? (string) $user->account_id : null;
        $workspaceId = $user->current_workspace_id ? (string) $user->current_workspace_id : null;
        $planModel = $user->account_id ? $user->account?->plan : null;
        $plan = $planModel?->slug?->value ?? $planModel?->name;

        return [
            'publicKey' => $this->websiteId,
            'userId' => $uid,
            'email' => $email,
            'name' => $name,
            'metadata' => [
                'account_id' => $accountId,
                'workspace_id' => $workspaceId,
                'plan' => $plan !== null ? (string) $plan : null,
                'locale' => $user->preferredLocale(),
            ],
            'timestamp' => $ts,
            'signature' => $sig,
            'baseUrl' => $this->baseUrl,
            'hideLauncher' => $this->hideDefaultLauncher,
            'theme' => [
                'accentColor' => '#c4276b',
                'backgroundColor' => '#faf7f1',
                'surfaceColor' => '#ffffff',
                'textColor' => '#1c1917',
                'mutedTextColor' => '#78716c',
                'borderColor' => '#e7e0d2',
                'headerBg' => '#faf7f1',
                'headerText' => '#1c1917',
                'borderRadius' => '16px',
                'brandName' => 'ai.ther Support',
            ],
        ];
    }

    public function isActive(): bool
    {
        return $this->enabled && $this->isConfigured();
    }

    public function rendersScript(): bool
    {
        return $this->isActive() && $this->provider !== self::PROVIDER_CUSTOM_URL;
    }

    /**
     * Full typed representation for storage and Admin UI forms.
     *
     * @return array{
     *     enabled: bool,
     *     provider: string,
     *     websiteId: string|null,
     *     baseUrl: string|null,
     *     customUrl: string|null,
     *     hideDefaultLauncher: bool,
     * }
     */
    public function toArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'provider' => $this->provider,
            'websiteId' => $this->websiteId,
            'baseUrl' => $this->baseUrl,
            'customUrl' => $this->customUrl,
            'hideDefaultLauncher' => $this->hideDefaultLauncher,
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private static function fromStorage(array $raw): self
    {
        $normalized = self::normalizeInput($raw);
        $provider = is_string($normalized['provider'] ?? null) && in_array($normalized['provider'], self::PROVIDERS, true)
            ? $normalized['provider']
            : self::PROVIDER_CRISP;

        $websiteId = $provider === self::PROVIDER_CUSTOM_URL
            ? null
            : self::sanitizeWebsiteId(self::trimNullableString($normalized['websiteId'] ?? null), $provider);

        $rawBaseUrl = self::trimNullableString($normalized['baseUrl'] ?? null);
        $baseUrl = match ($provider) {
            self::PROVIDER_CHATWOOT => self::sanitizeHttpsUrl($rawBaseUrl, false),
            self::PROVIDER_WIRED_SUPPORT => self::sanitizeHttpsUrl($rawBaseUrl ?? self::WIRED_SUPPORT_DEFAULT_BASE_URL, false),
            default => null,
        };

        $customUrl = $provider === self::PROVIDER_CUSTOM_URL
            ? self::sanitizeHttpsUrl(self::trimNullableString($normalized['customUrl'] ?? null), true)
            : null;

        return new self(
            enabled: (bool) ($normalized['enabled'] ?? false),
            provider: $provider,
            websiteId: $websiteId,
            baseUrl: $baseUrl,
            customUrl: $customUrl,
            hideDefaultLauncher: (bool) ($normalized['hideDefaultLauncher'] ?? false),
        );
    }

    /**
     * Accept camelCase keys (canonical) as well as snake_case aliases.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalizeInput(array $input): array
    {
        return [
            'enabled' => $input['enabled'] ?? false,
            'provider' => $input['provider'] ?? self::PROVIDER_CRISP,
            'websiteId' => $input['websiteId'] ?? $input['website_id'] ?? null,
            'baseUrl' => $input['baseUrl'] ?? $input['base_url'] ?? null,
            'customUrl' => $input['customUrl'] ?? $input['custom_url'] ?? null,
            'hideDefaultLauncher' => $input['hideDefaultLauncher'] ?? $input['hide_default_launcher'] ?? false,
        ];
    }

    private static function trimNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function sanitizeWebsiteId(?string $value, string $provider): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        $pattern = match ($provider) {
            self::PROVIDER_CRISP,
            self::PROVIDER_CHATWOOT => '/^[A-Za-z0-9_-]{4,128}$/',
            self::PROVIDER_WIRED_SUPPORT => '/^[A-Za-z0-9_-]{8,128}$/',
            self::PROVIDER_INTERCOM => '/^[A-Za-z0-9_-]{4,64}$/',
            self::PROVIDER_TAWK => '/^[A-Za-z0-9]{10,64}\/[A-Za-z0-9_-]{1,64}$/',
            default => null,
        };

        if ($pattern === null || preg_match($pattern, $trimmed) !== 1) {
            return null;
        }

        return $trimmed;
    }

    public static function sanitizeHttpsUrl(?string $value, bool $allowPathAndQuery = true): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '' || preg_match('/[\s<>"\'`\x00-\x1F\x7F]/', $trimmed) === 1) {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if ($scheme !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if (! $allowPathAndQuery && (isset($parts['query']) || isset($parts['fragment']))) {
            return null;
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = (string) ($parts['path'] ?? '');

        if (! $allowPathAndQuery) {
            $path = rtrim($path, '/');

            return "https://{$host}{$port}{$path}";
        }

        return $trimmed;
    }

    private static function websiteIdErrorMessage(string $provider): string
    {
        return match ($provider) {
            self::PROVIDER_TAWK => 'The Tawk.to ID must be in the format propertyId/widgetId using only alphanumeric characters.',
            default => 'The website ID may only contain letters, numbers, hyphens, and underscores.',
        };
    }
}
