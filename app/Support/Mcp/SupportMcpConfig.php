<?php

declare(strict_types=1);

namespace App\Support\Mcp;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SupportMcpConfig
{
    public const string SETTING_KEY = 'support_mcp';

    public const bool DEFAULT_ALLOW_AUTO_REFUND = false;

    public const int DEFAULT_AUTO_REFUND_MAX_DAYS = 7;

    public const int MIN_AUTO_REFUND_MAX_DAYS = 1;

    public const int MAX_AUTO_REFUND_MAX_DAYS = 30;

    public const int DEFAULT_AUTO_REFUND_MAX_CENTS = 50000;

    public const int MIN_AUTO_REFUND_MAX_CENTS = 100;

    public const int MAX_AUTO_REFUND_MAX_CENTS = 500000;

    /**
     * @return array{
     *     enabled: bool,
     *     allow_auto_refund: bool,
     *     auto_refund_max_days: int,
     *     auto_refund_max_cents: int
     * }
     */
    public static function settings(): array
    {
        $defaults = [
            'enabled' => (bool) config('trypost.support_mcp.enabled', true),
            'allow_auto_refund' => self::DEFAULT_ALLOW_AUTO_REFUND,
            'auto_refund_max_days' => self::DEFAULT_AUTO_REFUND_MAX_DAYS,
            'auto_refund_max_cents' => self::DEFAULT_AUTO_REFUND_MAX_CENTS,
        ];

        try {
            if (! Schema::hasTable('app_settings')) {
                return $defaults;
            }

            $raw = DB::table('app_settings')
                ->where('key', self::SETTING_KEY)
                ->value('value');

            if ($raw === null) {
                return $defaults;
            }

            if (is_bool($raw)) {
                return [...$defaults, 'enabled' => $raw];
            }

            $decoded = is_array($raw) ? $raw : null;

            if (is_string($raw)) {
                $parsedJson = json_decode($raw, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    if (is_bool($parsedJson)) {
                        return [...$defaults, 'enabled' => $parsedJson];
                    }

                    if (is_array($parsedJson)) {
                        $decoded = $parsedJson;
                    }
                } else {
                    $parsedBool = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                    if ($parsedBool !== null) {
                        return [...$defaults, 'enabled' => $parsedBool];
                    }
                }
            }

            if (! is_array($decoded)) {
                return $defaults;
            }

            $enabled = array_key_exists('enabled', $decoded)
                ? (bool) $decoded['enabled']
                : $defaults['enabled'];

            $allowAutoRefund = array_key_exists('allow_auto_refund', $decoded)
                ? (bool) $decoded['allow_auto_refund']
                : $defaults['allow_auto_refund'];

            $maxDays = array_key_exists('auto_refund_max_days', $decoded)
                ? max(self::MIN_AUTO_REFUND_MAX_DAYS, min(self::MAX_AUTO_REFUND_MAX_DAYS, (int) $decoded['auto_refund_max_days']))
                : $defaults['auto_refund_max_days'];

            $maxCents = array_key_exists('auto_refund_max_cents', $decoded)
                ? max(self::MIN_AUTO_REFUND_MAX_CENTS, min(self::MAX_AUTO_REFUND_MAX_CENTS, (int) $decoded['auto_refund_max_cents']))
                : $defaults['auto_refund_max_cents'];

            return [
                'enabled' => $enabled,
                'allow_auto_refund' => $allowAutoRefund,
                'auto_refund_max_days' => $maxDays,
                'auto_refund_max_cents' => $maxCents,
            ];
        } catch (Throwable) {
            return $defaults;
        }
    }

    public static function isEnabled(): bool
    {
        return self::settings()['enabled'];
    }

    public static function allowAutoRefund(): bool
    {
        return self::settings()['allow_auto_refund'];
    }

    public static function autoRefundMaxDays(): int
    {
        return self::settings()['auto_refund_max_days'];
    }

    public static function autoRefundMaxCents(): int
    {
        return self::settings()['auto_refund_max_cents'];
    }
}
