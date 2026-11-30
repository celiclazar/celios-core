<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Models\Setting;
use Celios\Core\Services\ModuleManager;
use Celios\Core\Support\SecretValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /**
     * Keys manageable by users with View:ThemeSettingsPage permission.
     *
     * @var array<int, string>
     */
    protected const THEME_SETTING_KEYS = [
        'frontend_theme',
        'admin_theme',
        'active_theme',
        'theme_menu_locations',
    ];

    /**
     * Keys that inject raw executable scripts or toggle system modules/plans (strictly Super Admin).
     *
     * @var array<int, string>
     */
    protected const SUPER_ADMIN_ONLY_KEYS = [
        'active_modules',
        'current_pricing_plan',
        'cookie_analytics_scripts',
        'cookie_marketing_scripts',
        'cookie_functional_scripts',
    ];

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
        $isSuperAdmin = $user && $user->hasAnyRole(['super_admin', 'super-admin']);
        $isAdmin = $isSuperAdmin || ($user && ($user->hasRole('admin') || $user->can('Manage:Settings')));
        $canManageTheme = $isAdmin || ($user && $user->can('View:ThemeSettingsPage'));
        $canManageNewsletter = $isAdmin || ($user && $user->can('View:NewsletterSettingsPage'));
        $canManageCookies = $isAdmin || ($user && $user->can('View:CookieSettingsPage'));

        abort_unless($canManageTheme || $canManageNewsletter || $canManageCookies, 403, 'Unauthorized to update system settings.');

        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        // Normalize and authorize EVERY requested key upfront before persisting anything
        $prepared = [];
        foreach ($validated['settings'] as $key => $value) {
            $settingKey = strtolower(trim((string) $key));
            if ($settingKey === '' || ! preg_match('/^[a-z0-9_.-]+$/', $settingKey)) {
                abort(422, 'Invalid setting key.');
            }

            if (in_array($settingKey, self::SUPER_ADMIN_ONLY_KEYS, true) && ! $isSuperAdmin) {
                abort(403, 'Only super administrators can modify system modules, plans, or raw head scripts.');
            }

            if (! $isAdmin) {
                $allowedForScopedUser = (in_array($settingKey, self::THEME_SETTING_KEYS, true) && $canManageTheme)
                    || (str_starts_with($settingKey, 'newsletter_') && $canManageNewsletter)
                    || (str_starts_with($settingKey, 'cookie_') && $canManageCookies);

                if (! $allowedForScopedUser) {
                    abort(403, "Unauthorized to modify setting [{$settingKey}].");
                }
            }

            $isSecret = $this->isSecretKey($settingKey);
            if ($isSecret && is_array($value)) {
                abort(422, "Secret setting [{$settingKey}] must be a scalar value.");
            }

            $storedValue = is_array($value) ? (string) json_encode($value) : (string) ($value ?? '');
            if ($isSecret && $storedValue !== '') {
                $storedValue = (string) SecretValue::encrypt($storedValue);
            }

            $prepared[$settingKey] = [
                'value' => $storedValue,
                'type' => is_array($value) ? 'json' : 'text',
            ];
        }

        DB::transaction(function () use ($prepared): void {
            foreach ($prepared as $settingKey => $payload) {
                Setting::updateOrCreate(
                    ['key' => $settingKey],
                    $payload
                );
                Cache::forget("setting.{$settingKey}");
            }
        });

        if (isset($prepared['active_modules']) || isset($prepared['current_pricing_plan'])) {
            Cache::forget('cms_active_modules');
        }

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
