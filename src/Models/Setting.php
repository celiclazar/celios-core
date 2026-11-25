<?php

namespace Celios\Core\Models;

use Celios\Core\Services\MenuResolverService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
    ];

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
