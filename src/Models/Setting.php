<?php

namespace Celios\Core\Models;

use Celios\Core\Services\MenuResolverService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    /**
     * Per-request in-memory memoization cache for setting() lookups.
     *
     * @var array<string, mixed>
     */
    protected static array $memo = [];

    protected $fillable = [
        'key',
        'value',
        'type',
    ];

    public static function hasMemo(string $key): bool
    {
        return array_key_exists($key, static::$memo);
    }

    public static function getMemo(string $key): mixed
    {
        return static::$memo[$key] ?? null;
    }

    public static function putMemo(string $key, mixed $value): void
    {
        static::$memo[$key] = $value;
    }

    public static function forgetMemo(?string $key = null): void
    {
        if ($key === null) {
            static::$memo = [];

            return;
        }

        unset(static::$memo[$key]);
    }

    protected static function booted(): void
    {
        static::saved(function (Setting $setting) {
            if ($setting->wasChanged('key') && $setting->getOriginal('key')) {
                static::forgetCachedKey((string) $setting->getOriginal('key'));
            }

            if (filled($setting->key)) {
                static::forgetCachedKey((string) $setting->key);
            }
        });

        static::deleted(function (Setting $setting) {
            if (filled($setting->key)) {
                static::forgetCachedKey((string) $setting->key);
            }
        });
    }

    public static function forgetCachedKey(string $key): void
    {
        static::forgetMemo($key);

        try {
            Cache::forget("setting.{$key}");

            if ($key === 'active_modules') {
                Cache::forget('cms_active_modules');
            }

            if (in_array($key, ['theme_menu_locations', 'active_theme'], true)) {
                app(MenuResolverService::class)->clearAllLocationCaches();
            }
        } catch (\Throwable $e) {
            // Ignore cache failure
        }
    }
}
