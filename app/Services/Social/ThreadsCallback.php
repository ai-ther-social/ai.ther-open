<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Enums\SocialAccount\Platform;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ThreadsCallback
{
    private const string DELETION_CACHE_PREFIX = 'meta:threads:data-deletion:';

    /**
     * Decode and authenticate Meta's signed_request envelope.
     *
     * @return array<string, mixed>|null
     */
    public function payload(?string $signedRequest): ?array
    {
        if (! is_string($signedRequest) || substr_count($signedRequest, '.') !== 1) {
            return null;
        }

        [$encodedSignature, $encodedPayload] = explode('.', $signedRequest, 2);
        $signature = $this->base64UrlDecode($encodedSignature);
        $payload = $this->base64UrlDecode($encodedPayload);
        $appSecret = config('services.threads.client_secret');

        if ($signature === null || $payload === null || ! is_string($appSecret) || $appSecret === '') {
            return null;
        }

        $data = json_decode($payload, true);

        if (! is_array($data) || ($data['algorithm'] ?? null) !== 'HMAC-SHA256') {
            return null;
        }

        $expectedSignature = hash_hmac('sha256', $encodedPayload, $appSecret, true);

        if (! hash_equals($expectedSignature, $signature)) {
            return null;
        }

        return $data;
    }

    public function disconnect(string $userId): int
    {
        $accounts = SocialAccount::query()
            ->where('platform', Platform::Threads)
            ->where('platform_user_id', $userId)
            ->get();

        $accounts->each(fn (SocialAccount $account): bool => $account->deleteQuietly());

        return $accounts->count();
    }

    /**
     * @return array{confirmation_code: string}
     */
    public function createDeletionRequest(string $userId): array
    {
        $confirmationCode = Str::random(40);

        Cache::put(self::DELETION_CACHE_PREFIX.$confirmationCode, [
            'status' => 'complete',
            'user_id_hash' => hash('sha256', $userId),
        ], now()->addDays(30));

        return ['confirmation_code' => $confirmationCode];
    }

    /**
     * @return array{status: string, confirmation_code: string}|null
     */
    public function deletionStatus(string $confirmationCode): ?array
    {
        $deletion = Cache::get(self::DELETION_CACHE_PREFIX.$confirmationCode);

        if (! is_array($deletion) || ($deletion['status'] ?? null) !== 'complete') {
            return null;
        }

        return [
            'status' => 'complete',
            'confirmation_code' => $confirmationCode,
        ];
    }

    private function base64UrlDecode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            return null;
        }

        return $decoded;
    }
}
