<?php

use Celios\Core\Models\Setting;
use Celios\Core\Services\ModuleManager;
use Illuminate\Support\Facades\Cache;

if (! function_exists('setting')) {
    function setting($key, $default = null)
    {
        $missingSentinel = '__celios_setting_missing__';
        $nullSentinel = '__celios_setting_null__';
        $cacheKey = "setting.{$key}";

        $fetchFromDb = static function () use ($key, $missingSentinel, $nullSentinel) {
            $setting = Setting::where('key', $key)->first();

            if (! $setting) {
                return $missingSentinel;
            }

            return $setting->value === null ? $nullSentinel : $setting->value;
        };

        try {
            $value = Cache::rememberForever($cacheKey, $fetchFromDb);
        } catch (Throwable $e) {
            try {
                $value = $fetchFromDb();
            } catch (Throwable $dbException) {
                return $default;
            }
        }

        if ($value === $missingSentinel) {
            return $default;
        }

        if ($value === $nullSentinel) {
            return null;
        }

        return $value;
    }
}

if (! function_exists('module_enabled')) {
    function module_enabled(string $module): bool
    {
        return ModuleManager::isEnabled($module);
    }
}

if (! function_exists('current_brand')) {
    function current_brand(?string $domain = null): ?\Celios\Core\Models\Brand
    {
        return \Celios\Core\Models\Brand::current($domain);
    }
}

if (! function_exists('active_locales')) {
    /**
     * Get associative array of active locales [code => Label] for current brand or global config.
     *
     * @return array<string, string>
     */
    function active_locales(): array
    {
        $all = config('locales.available', [
            'sr' => 'Srpski',
            'en' => 'English',
            'it' => 'Italiano',
        ]);

        try {
            $brand = current_brand();
            if ($brand && ! empty($brand->supported_locales) && is_array($brand->supported_locales)) {
                $filtered = array_intersect_key($all, array_flip($brand->supported_locales));
                if (! empty($filtered)) {
                    return $filtered;
                }
            }
        } catch (\Throwable $e) {
            // Fallback to all
        }

        return $all;
    }
}

if (! function_exists('active_locale_codes')) {
    /**
     * Get list of active locale codes (e.g. ['sr', 'en']).
     *
     * @return array<string>
     */
    function active_locale_codes(): array
    {
        return array_keys(active_locales());
    }
}

if (! function_exists('default_locale')) {
    /**
     * Get the default locale for the current brand or global config.
     */
    function default_locale(): string
    {
        try {
            $brand = current_brand();
            if ($brand && ! empty($brand->default_locale)) {
                return $brand->default_locale;
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        return config('locales.default', 'sr');
    }
}

if (! function_exists('is_dark_frontend_theme')) {
    /**
     * Determine whether the active (or given) frontend color palette is dark.
     */
    function is_dark_frontend_theme(?string $theme = null): bool
    {
        $theme ??= (string) setting('frontend_theme', \Celios\Core\Support\Themes\ThemePaletteRegistry::DEFAULT_THEME);

        try {
            if (app()->bound(\Celios\Core\Support\Themes\ThemePaletteRegistry::class)) {
                return app(\Celios\Core\Support\Themes\ThemePaletteRegistry::class)->isFrontendDark($theme);
            }
        } catch (\Throwable) {
            // Fallback during early boot / error pages without container bindings
        }

        return in_array($theme, ['modern-builder', 'midnight', 'obsidian'], true);
    }
}


