<?php

namespace Celios\Core\Filament;

use Awcodes\Curator\CuratorPlugin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Celios\Core\Filament\Pages\Auth\EditProfile;
use Celios\Core\Filament\Pages\Dashboard;
use Celios\Core\Http\Middleware\EnsureFilamentModuleEnabled;
use Celios\Core\Http\Middleware\SecurityHeadersMiddleware;
use Celios\Core\Services\ModuleRegistry;
use Celios\Core\Support\Themes\ThemePaletteRegistry;
use Filament\Contracts\Plugin;
use Filament\Enums\ThemeMode;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Notifications\Notification;
use Filament\Pages\BasePage;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Celios admin panel plugin.
 *
 * Owns everything that defines how the Celios admin looks and behaves so projects
 * receive theme, branding, hook, middleware and plugin updates via `celios:update`
 * without editing AdminPanelProvider. Every section can be turned off via fluent toggles.
 */
class CeliosPlugin implements Plugin
{
    protected bool $hasContentGroup = true;

    protected bool $hasMarketingGroup = true;

    protected bool $hasPaymentsGroup = true;

    protected bool $hasSystemGroup = true;

    protected bool $hasThemes = true;

    protected bool $hasBranding = true;

    protected bool $hasDefaults = true;

    protected bool $hasCurator = true;

    protected bool $hasShield = true;

    protected bool $hasSocialLogin = true;

    protected bool $hasFullCalendar = true;

    protected ?string $viteTheme = 'resources/css/filament/admin/theme.css';

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament('celios');

        return $plugin;
    }

    public function getId(): string
    {
        return 'celios';
    }

    public function withContentGroup(bool $condition = true): static
    {
        $this->hasContentGroup = $condition;

        return $this;
    }

    public function withMarketingGroup(bool $condition = true): static
    {
        $this->hasMarketingGroup = $condition;

        return $this;
    }

    public function withPaymentsGroup(bool $condition = true): static
    {
        $this->hasPaymentsGroup = $condition;

        return $this;
    }

    public function withSystemGroup(bool $condition = true): static
    {
        $this->hasSystemGroup = $condition;

        return $this;
    }

    /**
     * Admin themes (palettes from `admin_theme` setting, dark mode, Inter font, vite theme).
     */
    public function themes(bool $condition = true): static
    {
        $this->hasThemes = $condition;

        return $this;
    }

    /**
     * Brand name, logos and favicon from the active Brand / settings.
     */
    public function branding(bool $condition = true): static
    {
        $this->hasBranding = $condition;

        return $this;
    }

    /**
     * Celios panel defaults: dashboard, profile, render hooks, module auth middleware,
     * database notifications and bundled plugins (Curator, Shield, FullCalendar).
     */
    public function defaults(bool $condition = true): static
    {
        $this->hasDefaults = $condition;

        return $this;
    }

    public function curator(bool $condition = true): static
    {
        $this->hasCurator = $condition;

        return $this;
    }

    public function shield(bool $condition = true): static
    {
        $this->hasShield = $condition;

        return $this;
    }

    public function socialLogin(bool $condition = true): static
    {
        $this->hasSocialLogin = $condition;

        return $this;
    }

    public function fullCalendar(bool $condition = true): static
    {
        $this->hasFullCalendar = $condition;

        return $this;
    }

    /**
     * Vite entry for the admin theme. Pass null to skip (e.g. when the app sets its own).
     */
    public function viteTheme(?string $path): static
    {
        $this->viteTheme = $path;

        return $this;
    }

    public function register(Panel $panel): void
    {
        $this->registerAppearance($panel);

        // Discover core & module resources BEFORE registering FilamentShieldPlugin
        // so Shield sees Celios's published RoleResource and does not register a duplicate vendor RoleResource.
        $panel
            ->discoverResources(in: __DIR__.'/Resources', for: 'Celios\\Core\\Filament\\Resources')
            ->discoverPages(in: __DIR__.'/Pages', for: 'Celios\\Core\\Filament\\Pages')
            ->discoverWidgets(in: __DIR__.'/Widgets', for: 'Celios\\Core\\Filament\\Widgets');

        $discoveredModules = [];

        foreach ([base_path('packages'), base_path('Modules'), base_path('vendor/celios')] as $parentPath) {
            if (! File::exists($parentPath)) {
                continue;
            }

            foreach (File::directories($parentPath) as $moduleDir) {
                $dirName = basename($moduleDir);
                if ($dirName === 'core') {
                    continue;
                }

                $studlyName = Str::studly($dirName);
                if (isset($discoveredModules[$studlyName])) {
                    continue;
                }
                $discoveredModules[$studlyName] = true;

                $resPath = $moduleDir.'/Filament/Resources';
                if (File::exists($resPath)) {
                    $panel->discoverResources(in: $resPath, for: "Modules\\{$studlyName}\\Filament\\Resources");
                }

                $pagesPath = $moduleDir.'/Filament/Pages';
                if (File::exists($pagesPath)) {
                    $panel->discoverPages(in: $pagesPath, for: "Modules\\{$studlyName}\\Filament\\Pages");
                }

                $widgetsPath = $moduleDir.'/Filament/Widgets';
                if (File::exists($widgetsPath)) {
                    $panel->discoverWidgets(in: $widgetsPath, for: "Modules\\{$studlyName}\\Filament\\Widgets");
                }
            }
        }

        $this->registerDefaults($panel);
    }

    public function boot(Panel $panel): void
    {
        $navigationGroups = [];

        if ($this->hasContentGroup) {
            $navigationGroups[] = NavigationGroup::make(fn () => __('sidebar.group_content'))
                ->icon('heroicon-o-document-text')
                ->collapsible();
        }

        if ($this->hasMarketingGroup) {
            $navigationGroups[] = NavigationGroup::make(fn () => __('sidebar.group_marketing'))
                ->icon('heroicon-o-megaphone')
                ->collapsed();
        }

        foreach (ModuleRegistry::resolveNavigationGroups() as $moduleGroup) {
            $navigationGroups[] = $moduleGroup;
        }

        if ($this->hasPaymentsGroup) {
            $navigationGroups[] = NavigationGroup::make(fn () => __('sidebar.group_payments'))
                ->icon('heroicon-o-credit-card')
                ->collapsed();
        }

        if ($this->hasSystemGroup) {
            $navigationGroups[] = NavigationGroup::make(fn () => __('sidebar.group_system'))
                ->icon('heroicon-o-shield-check')
                ->collapsed();
        }

        $panel->navigationGroups($navigationGroups);

        $this->configureValidationErrorReporting();
    }

    protected function configureValidationErrorReporting(): void
    {
        if (BasePage::$reportValidationErrorUsing !== null) {
            return;
        }

        BasePage::$reportValidationErrorUsing = static function (ValidationException $exception): void {
            $messages = array_values(array_unique(array_filter(
                $exception->validator->errors()->all(),
                static fn ($msg) => is_string($msg) && trim($msg) !== ''
            )));

            if ($messages === []) {
                return;
            }

            $visible = array_slice($messages, 0, 3);
            $remaining = count($messages) - count($visible);

            if ($remaining > 0) {
                $visible[] = __('notifications.validation_error_more', ['count' => $remaining]);
            }

            Notification::make()
                ->title(__('notifications.validation_error_title'))
                ->body(implode("\n", $visible))
                ->danger()
                ->send();
        };
    }

    protected function registerAppearance(Panel $panel): void
    {
        if ($this->hasThemes) {
            $registry = app(ThemePaletteRegistry::class);
            $adminTheme = (string) setting('admin_theme', ThemePaletteRegistry::DEFAULT_THEME);
            $isDarkDefault = $registry->isAdminDarkDefault($adminTheme);
            $isForceDark = $registry->isAdminForceDark($adminTheme);

            if ($this->viteTheme) {
                $panel->viteTheme($this->viteTheme);
            }

            $panel
                ->colors($registry->filamentColors($adminTheme))
                ->font('Inter')
                ->darkMode($isDarkDefault, $isForceDark)
                ->defaultThemeMode($isDarkDefault ? ThemeMode::Dark : ThemeMode::System)
                ->renderHook(PanelsRenderHook::HEAD_START, fn () => view('filament.hooks.theme-attribute'));
        }

        if ($this->hasBranding) {
            $panel
                ->brandName(fn () => current_brand()?->name ?: setting('site_name', 'Celios CMS'))
                ->brandLogo(fn () => current_brand()?->logo_light_url ?: static::publicAsset('images/light-logo.png'))
                ->darkModeBrandLogo(fn () => current_brand()?->logo_dark_url
                    ?: static::publicAsset('images/dark-logo.png')
                    ?: static::publicAsset('images/light-logo.png'))
                ->brandLogoHeight('2rem')
                ->favicon(fn () => current_brand()?->favicon_url ?: 'favicon.ico');
        }
    }

    protected function registerDefaults(Panel $panel): void
    {
        if (! $this->hasDefaults) {
            return;
        }

        $panel
            ->databaseNotifications()
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.hooks.sidebar-header'))
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn () => view('filament.hooks.topbar-brand'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.hooks.validation-error-scroll'))
            ->pages([Dashboard::class])
            ->profile(EditProfile::class)
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('My Profile')
                    ->url(fn (): string => EditProfile::getUrl())
                    ->icon('heroicon-m-user-circle'),
            ])
            ->middleware([
                SecurityHeadersMiddleware::class,
            ])
            ->authMiddleware([
                EnsureFilamentModuleEnabled::class,
            ]);

        if ($this->hasSocialLogin) {
            $panel->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => view('filament.hooks.social-login'));
        }

        if ($this->hasCurator && class_exists(CuratorPlugin::class) && ! $panel->hasPlugin('awcodes/curator')) {
            $panel->plugin(
                CuratorPlugin::make()
                    ->label(fn () => __('sidebar.media'))
                    ->pluralLabel(fn () => __('sidebar.media'))
                    ->navigationIcon('heroicon-o-photo')
                    ->navigationGroup(fn () => __('sidebar.group_content'))
                    ->navigationSort(4)
            );
        }

        if ($this->hasShield && class_exists(FilamentShieldPlugin::class) && ! $panel->hasPlugin('filament-shield')) {
            $panel->plugin(
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn () => __('sidebar.group_system'))
                    ->navigationIcon('heroicon-o-shield-check')
                    ->navigationSort(2)
            );
        }

        foreach (ModuleRegistry::getPanelPlugins() as $pluginId => $factory) {
            if ($pluginId === 'filament-fullcalendar' && ! $this->hasFullCalendar) {
                continue;
            }

            if (! $panel->hasPlugin($pluginId)) {
                $plugin = $factory();
                if ($plugin !== null) {
                    $panel->plugin($plugin);
                }
            }
        }
    }

    protected static function publicAsset(string $path): ?string
    {
        return file_exists(public_path($path)) ? asset($path) : null;
    }
}
