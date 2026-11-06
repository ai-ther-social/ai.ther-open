<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\PostHog\SendEvent;
use App\Models\Account;
use App\Services\Social\TokenRedactor;
use Illuminate\Support\Facades\Log;
use PostHog\PostHog;
use RuntimeException;
use Throwable;

class PostHogService
{
    public static function isEnabled(): bool
    {
        return (bool) config('services.posthog.enabled')
            && (bool) config('services.posthog.api_key');
    }

    /**
     * Gate for call sites that pre-check before ever reaching capture()/
     * identify() — e.g. to skip dispatching a job at all when disabled.
     * Also true in the local environment so that path still logs locally
     * (via capture()'s own logLocally()) even without a real API key.
     */
    public static function shouldTrack(): bool
    {
        return self::isEnabled() || app()->environment('local');
    }

    public static function shouldTrackOptional(): bool
    {
        return self::isEnabled() && (bool) config('services.posthog.optional_enabled');
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function capture(string $distinctId, string $event, array $properties = [], ?Account $account = null): void
    {
        $this->captureInternal($distinctId, $event, $properties, $account, optional: true);
    }

    /**
     * Billing facts are operationally essential and are not covered by the
     * optional analytics consent gate.
     *
     * @param  array<string, mixed>  $properties
     */
    public function captureEssential(string $distinctId, string $event, array $properties = [], ?Account $account = null): void
    {
        $this->captureInternal($distinctId, $event, $properties, $account, optional: false);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function captureInternal(string $distinctId, string $event, array $properties, ?Account $account, bool $optional): void
    {
        try {
            $payload = [
                'distinctId' => $distinctId,
                'event' => $event,
                'properties' => $properties,
            ];

            if ($account) {
                $payload['properties']['$groups'] = ['account' => (string) $account->id];
                $payload['properties']['account_id'] = (string) $account->id;
                $payload['properties']['plan'] = $account->plan?->name;
            }

            $this->logLocally('capture', $payload);

            if (self::isEnabled() && (! $optional || self::shouldTrackOptional())) {
                $this->dispatch('capture', $payload, $optional);
            }
        } catch (Throwable $e) {
            Log::warning('PostHogService: failed to capture event', [
                'event' => $event,
                'error' => TokenRedactor::redact($e->getMessage()),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function identify(string $distinctId, array $properties = []): void
    {
        try {
            $payload = [
                'distinctId' => $distinctId,
                'properties' => $properties,
            ];

            $this->logLocally('identify', $payload);

            if (self::isEnabled() && self::shouldTrackOptional()) {
                $this->dispatch('identify', $payload, optional: true);
            }
        } catch (Throwable $e) {
            Log::warning('PostHogService: failed to identify', [
                'error' => TokenRedactor::redact($e->getMessage()),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function groupIdentify(string $groupType, string $groupKey, array $properties = []): void
    {
        try {
            $payload = [
                'groupType' => $groupType,
                'groupKey' => $groupKey,
                'properties' => $properties,
            ];

            $this->logLocally('groupIdentify', $payload);

            if (self::isEnabled() && self::shouldTrackOptional()) {
                $this->dispatch('groupIdentify', $payload, optional: true);
            }
        } catch (Throwable $e) {
            Log::warning('PostHogService: failed to group identify', [
                'error' => TokenRedactor::redact($e->getMessage()),
            ]);
        }
    }

    /**
     * Send a group update in the current job so its uniqueness and overlap
     * locks remain held until PostHog has accepted the latest snapshot.
     *
     * @param  array<string, mixed>  $properties
     */
    public function groupIdentifyNow(string $groupType, string $groupKey, array $properties = []): void
    {
        $payload = [
            'groupType' => $groupType,
            'groupKey' => $groupKey,
            'properties' => $properties,
        ];

        $this->logLocally('groupIdentify', $payload);

        if (! self::isEnabled()) {
            return;
        }

        if (! PostHog::groupIdentify($payload) || ! PostHog::flush()) {
            throw new RuntimeException('PostHog group identify failed.');
        }
    }

    /**
     * Local-only visibility into what would be sent to PostHog, so events can
     * be verified from laravel.log without a real API key configured.
     *
     * @param  array<string, mixed>  $payload
     */
    private function logLocally(string $method, array $payload): void
    {
        if (! app()->environment('local')) {
            return;
        }

        Log::info("PostHogService: {$method}", TokenRedactor::redactArray($payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function dispatch(string $method, array $payload, bool $optional): void
    {
        try {
            SendEvent::dispatch($method, $payload, $optional);
        } catch (Throwable $e) {
            Log::warning('PostHogService: failed to dispatch event', ['method' => $method, 'error' => TokenRedactor::redact($e->getMessage())]);
        }
    }
}
