<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    use HasUuids;

    public const string CACHE_KEY_PREFIX = 'app_setting:';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            Cache::forget(self::cacheKey($setting->key));
        });

        static::deleted(function (self $setting): void {
            Cache::forget(self::cacheKey($setting->key));
        });
    }

    public static function cacheKey(string $key): string
    {
        return self::CACHE_KEY_PREFIX.$key;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        /** @var array{found: bool, value: mixed} $cached */
        $cached = Cache::remember(
            self::cacheKey($key),
            now()->addHour(),
            static function () use ($key): array {
                $setting = self::query()->where('key', $key)->first();

                if ($setting === null) {
                    return ['found' => false, 'value' => null];
                }

                return ['found' => true, 'value' => $setting->value];
            },
        );

        return $cached['found'] ? $cached['value'] : $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        $setting = self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget(self::cacheKey($key));

        return $setting;
    }

    public static function forget(string $key): void
    {
        self::query()->where('key', $key)->delete();

        Cache::forget(self::cacheKey($key));
    }
}
