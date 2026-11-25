<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Models\Setting;
use Celios\Core\Services\ModuleManager;
use Celios\Core\Support\SecretValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    /**
     * Explicit allowlist of non-sensitive setting keys safe for unauthenticated clients.
     *
     * @var array<int, string>
     */
    public const PUBLIC_SETTING_KEYS = [
        'site_name',
        'site_description',
        'site_tagline',
        'frontend_theme',
        'active_theme',
        'theme_menu_locations',
        'cookie_consent_enabled',
        'cookie_banner_position',
        'cookie_consent_expiry_days',
        'cookie_privacy_url',
        'cookie_consent_title',
        'cookie_consent_description',
        'cookie_categories',
        'newsletter_double_opt_in',
        'newsletter_company_address',
        'contact_email',
        'contact_phone',
        'social_links',
    ];

    /**
     * Setting keys that contain secrets and must be encrypted at rest.
     *
     * @var array<int, string>
     */
    public const SECRET_SETTING_KEYS = [
        'newsletter_smtp_password',
        'smtp_password',
        'mail_password',
        'stripe_secret',
        'turnstile_secret_key',
        'recaptcha_secret_key',
    ];

    /**
     * Get public site settings, theme configuration, locales, and active modules.
     */
    public function index(): JsonResponse
    {
        $allowedKeys = array_values(array_unique(array_merge(
            self::PUBLIC_SETTING_KEYS,
            (array) config('security.public_setting_keys', [])
        )));

        $publicSettings = Setting::query()
            ->whereIn('key', $allowedKeys)
            ->pluck('value', 'key')
            ->toArray();

        $brand = current_brand();
        $brandData = $brand ? [
            'id' => $brand->id,
            'name' => $brand->name,
            'slug' => $brand->slug,
            'headline' => $brand->headline,
            'description' => $brand->description,
            'copyright_text' => $brand->copyright_text,
            'primary_domain' => $brand->primary_domain,
            'domains' => $brand->domains,
            'logo_light_url' => $brand->logo_light_url,
            'logo_dark_url' => $brand->logo_dark_url,
            'favicon_url' => $brand->favicon_url,
            'company_name' => $brand->company_name,
            'email' => $brand->email,
            'phone' => $brand->phone,
            'address' => $brand->address,
            'city' => $brand->city,
            'postal_code' => $brand->postal_code,
            'country' => $brand->country,
            'tax_id' => $brand->tax_id,
            'social_links' => $brand->social_links,
            'default_locale' => $brand->default_locale,
            'supported_locales' => $brand->supported_locales,
            'default_currency' => $brand->default_currency,
            'supported_currencies' => $brand->supported_currencies,
            'currency_symbol_position' => $brand->currency_symbol_position,
        ] : null;

        return response()->json([
            'site_name' => $brand?->name ?: setting('site_name', config('app.name', 'Celios CMS')),
            'brand' => $brandData,
            'frontend_theme' => setting('frontend_theme', 'ocean'),
            'default_locale' => $brand?->default_locale ?: config('locales.default', 'sr'),
            'available_locales' => function_exists('active_locales')
                ? active_locales()
                : config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']),
            'active_modules' => ModuleManager::getActiveModules(),
            'current_plan' => ModuleManager::getCurrentPlan(),
            'settings' => $publicSettings,
        ]);
    }

    /**
     * Update key-value site settings (Admin).
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $canManageSettings = $user
            && (
                $user->hasAnyRole(['super_admin', 'super-admin', 'admin'])
                || $user->can('Manage:Settings')
                || $user->can('View:ThemeSettingsPage')
            );

        abort_unless($canManageSettings, 403, 'Unauthorized to update system settings.');

        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            $settingKey = (string) $key;

            // Only super admins may toggle active modules or pricing plans via API
            if (in_array($settingKey, ['active_modules', 'current_pricing_plan'], true)
                && ! $user->hasAnyRole(['super_admin', 'super-admin'])) {
                abort(403, 'Only super administrators can modify system modules or plans.');
            }

            $storedValue = is_array($value) ? json_encode($value) : (string) ($value ?? '');

            if (! is_array($value) && $this->isSecretKey($settingKey)) {
                $storedValue = (string) SecretValue::encrypt($storedValue);
            }

            Setting::updateOrCreate(
                ['key' => $settingKey],
                ['value' => $storedValue, 'type' => is_array($value) ? 'json' : 'text']
            );
            Cache::forget("setting.{$settingKey}");
        }

        Cache::forget('cms_active_modules');

        return response()->json([
            'message' => 'Settings updated successfully.',
        ]);
    }

    protected function isSecretKey(string $key): bool
    {
        $lower = strtolower($key);

        if (in_array($lower, self::SECRET_SETTING_KEYS, true)) {
            return true;
        }

        return str_contains($lower, 'password')
            || str_contains($lower, 'secret')
            || str_contains($lower, 'api_key')
            || str_contains($lower, 'private_key')
            || str_contains($lower, 'access_token');
    }
}
