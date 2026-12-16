<?php

namespace Celios\Core;

use Awcodes\Curator\Models\Media as CuratorMedia;
use BezhanSalleh\LanguageSwitch\Http\Middleware\SwitchLanguageLocale;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Celios\Core\Console\Commands\CeliosAssetsCommand;
use Celios\Core\Console\Commands\GenerateSitemapCommand;
use Celios\Core\Console\Commands\InstallCeliosCommand;
use Celios\Core\Console\Commands\MakeModuleCommand;
use Celios\Core\Console\Commands\UpdateCeliosCommand;
use Celios\Core\Enums\DocumentAccessLevel;
use Celios\Core\Enums\PageType;
use Celios\Core\Filament\Traits\HasModuleToggle;
use Celios\Core\Http\Controllers\CmsPageController;
use Celios\Core\Http\Middleware\AdminAccess;
use Celios\Core\Http\Middleware\ApiLocalizationMiddleware;
use Celios\Core\Http\Middleware\EnsureModuleEnabled;
use Celios\Core\Http\Middleware\EnsureUserIsActive;
use Celios\Core\Http\Middleware\HandleCmsRedirects;
use Celios\Core\Http\Middleware\LocalizationMiddleware;
use Celios\Core\Http\Middleware\SecurityHeadersMiddleware;
use Celios\Core\Listeners\SecurityEventSubscriber;
use Celios\Core\Livewire\Hooks\EnsureModuleEnabledHook;
use Celios\Core\Models\Brand;
use Celios\Core\Models\Category;
use Celios\Core\Models\Document;
use Celios\Core\Models\DocumentCategory;
use Celios\Core\Models\Form;
use Celios\Core\Models\FormSubmission;
use Celios\Core\Models\Media;
use Celios\Core\Models\Menu;
use Celios\Core\Models\MenuItem;
use Celios\Core\Models\NewsletterCampaign;
use Celios\Core\Models\NewsletterSubscriber;
use Celios\Core\Models\Page;
use Celios\Core\Models\PageRevision;
use Celios\Core\Models\Post;
use Celios\Core\Models\Redirect;
use Celios\Core\Models\Section;
use Celios\Core\Models\Setting;
use Celios\Core\Models\User;
use Celios\Core\Observers\ContentCacheObserver;
use Celios\Core\Observers\SitemapObserver;
use Celios\Core\Policies\ActivityPolicy;
use Celios\Core\Policies\BrandPolicy;
use Celios\Core\Policies\CategoryPolicy;
use Celios\Core\Policies\DocumentCategoryPolicy;
use Celios\Core\Policies\DocumentPolicy;
use Celios\Core\Policies\FormPolicy;
use Celios\Core\Policies\FormSubmissionPolicy;
use Celios\Core\Policies\MediaPolicy;
use Celios\Core\Policies\MenuItemPolicy;
use Celios\Core\Policies\MenuPolicy;
use Celios\Core\Policies\NewsletterCampaignPolicy;
use Celios\Core\Policies\NewsletterSubscriberPolicy;
use Celios\Core\Policies\PagePolicy;
use Celios\Core\Policies\PageRevisionPolicy;
use Celios\Core\Policies\PostPolicy;
use Celios\Core\Policies\RedirectPolicy;
use Celios\Core\Policies\RolePolicy;
use Celios\Core\Policies\SectionPolicy;
use Celios\Core\Policies\UserPolicy;
use Celios\Core\Providers\ModuleServiceProvider;
use Celios\Core\Rendering\BlockRendererRegistry;
use Celios\Core\Rendering\Blocks\AuthorBioBlockRenderer;
use Celios\Core\Rendering\Blocks\ButtonBlockRenderer;
use Celios\Core\Rendering\Blocks\ColorSystemBlockRenderer;
use Celios\Core\Rendering\Blocks\CtaBlockRenderer;
use Celios\Core\Rendering\Blocks\CtaSandboxBlockRenderer;
use Celios\Core\Rendering\Blocks\CustomSectionBlockRenderer;
use Celios\Core\Rendering\Blocks\DocumentsBlockRenderer;
use Celios\Core\Rendering\Blocks\FaqBlockRenderer;
use Celios\Core\Rendering\Blocks\FeaturesBlockRenderer;
use Celios\Core\Rendering\Blocks\FeaturesCardsBlockRenderer;
use Celios\Core\Rendering\Blocks\FormBlockRenderer;
use Celios\Core\Rendering\Blocks\GalleryBlockRenderer;
use Celios\Core\Rendering\Blocks\HeroSectionBlockRenderer;
use Celios\Core\Rendering\Blocks\HeroShowcaseBlockRenderer;
use Celios\Core\Rendering\Blocks\ImageBlockRenderer;
use Celios\Core\Rendering\Blocks\InteractiveShowcaseBlockRenderer;
use Celios\Core\Rendering\Blocks\NewsletterBlockRenderer;
use Celios\Core\Rendering\Blocks\PortfolioShowcaseBlockRenderer;
use Celios\Core\Rendering\Blocks\PostsBlockRenderer;
use Celios\Core\Rendering\Blocks\SectionReferenceBlockRenderer;
use Celios\Core\Rendering\Blocks\SliderBlockRenderer;
use Celios\Core\Rendering\Blocks\StatsBlockRenderer;
use Celios\Core\Rendering\Blocks\TextBlockRenderer;
use Celios\Core\Rendering\ContentCacheManager;
use Celios\Core\Rendering\ContentRenderer;
use Celios\Core\Rendering\View\BlockViewComposer;
use Celios\Core\Services\ModuleManager;
use Celios\Core\Services\Redirects\RedirectService;
use Celios\Core\Services\Security\CaptchaService;
use Celios\Core\Services\Security\ClamAvFileScanner;
use Celios\Core\Services\Security\FileScannerInterface;
use Celios\Core\Services\Security\NullFileScanner;
use Celios\Core\Services\Seo\SeoService;
use Celios\Core\Services\Shield\CeliosShield;
use Celios\Core\Services\ThemeInstallerService;
use Celios\Core\Services\ThemeManager;
use Celios\Core\Support\Assets\CeliosAssets;
use Celios\Core\Support\Assets\CssGenerator;
use Celios\Core\Support\Themes\ThemePaletteRegistry;
use Celios\Core\View\Components\Content as ContentComponent;
use Celios\Core\View\Components\SeoHead as SeoHeadComponent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\CpuLoadHealthCheck\CpuLoadCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\PingCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Facades\Health;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Models\Role;

class CeliosServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('celios', function () {
            return new Celios;
        });

        // Register Celios Shield (with dynamic module discovery filter)
        $this->app->scoped('filament-shield', fn (): CeliosShield => new CeliosShield);

        // Asset & Theme Palette registries (packages register styles and palettes here)
        $this->app->singleton(ThemePaletteRegistry::class);
        $this->app->alias(ThemePaletteRegistry::class, 'celios.themes');
        $this->app->singleton(CeliosAssets::class);
        $this->app->alias(CeliosAssets::class, 'celios.assets');
        $this->app->singleton(CssGenerator::class);

        // 1. Auto-merge Core configs
        if (file_exists(__DIR__.'/../config/celios.php')) {
            $this->mergeConfigFrom(__DIR__.'/../config/celios.php', 'celios');
        }

        if (file_exists(__DIR__.'/../config/modules.php')) {
            $this->mergeConfigFrom(__DIR__.'/../config/modules.php', 'modules');
        }

        if (file_exists(__DIR__.'/../config/locales.php')) {
            $this->mergeConfigFrom(__DIR__.'/../config/locales.php', 'locales');
        }

        if (file_exists(__DIR__.'/../config/sitemap.php')) {
            $this->mergeConfigFrom(__DIR__.'/../config/sitemap.php', 'sitemap');
        }

        if (file_exists(__DIR__.'/../config/security.php')) {
            $this->mergeConfigFrom(__DIR__.'/../config/security.php', 'security');
        }

        // Ensure private storage disks required by core features always exist even in minimal starter installs
        if (! config('filesystems.disks.documents')) {
            config([
                'filesystems.disks.documents' => [
                    'driver' => 'local',
                    'root' => storage_path('app/private/documents'),
                    'serve' => false,
                    'throw' => false,
                    'report' => false,
                ],
            ]);
        }

        if (! config('filesystems.disks.submissions')) {
            config([
                'filesystems.disks.submissions' => [
                    'driver' => 'local',
                    'root' => storage_path('app/private/submissions'),
                    'serve' => false,
                    'throw' => false,
                    'report' => false,
                ],
            ]);
        }

        if (! config('filesystems.disks.backups')) {
            config([
                'filesystems.disks.backups' => [
                    'driver' => 'local',
                    'root' => storage_path('app/private/backups'),
                    'serve' => false,
                    'throw' => false,
                    'report' => false,
                ],
            ]);
        }

        // Apply default Sanctum token expiration if not already configured by the host application
        $tokenExpiration = config('security.api.token_expiration');
        if (config('sanctum.expiration') === null && $tokenExpiration !== null && $tokenExpiration !== '') {
            config(['sanctum.expiration' => (int) $tokenExpiration]);
        }

        // Ensure Livewire payload nesting depth accommodates nested Filament section/column builders
        if ((int) config('livewire.payload.max_nesting_depth', 10) < 30) {
            config(['livewire.payload.max_nesting_depth' => 30]);
        }

        // Register Security Services
        $this->app->singleton(CaptchaService::class);
        $this->app->bind(
            FileScannerInterface::class,
            function () {
                $driver = config('security.scanner.driver', 'null');

                return match ($driver) {
                    'clamav' => new ClamAvFileScanner,
                    default => new NullFileScanner,
                };
            }
        );

        // Register Theme Engine Services
        $this->app->singleton(ThemeManager::class);
        $this->app->singleton(ThemeInstallerService::class);
        $this->app->singleton(SeoService::class);
        $this->app->singleton(RedirectService::class);

        // Register OOP Content Rendering & Caching Engine (scoped for Octane / queue safety)
        $this->app->scoped(ContentCacheManager::class);
        $this->app->singleton(BlockRendererRegistry::class, function ($app): BlockRendererRegistry {
            return (new BlockRendererRegistry($app))->registerMany([
                AuthorBioBlockRenderer::class,
                ButtonBlockRenderer::class,
                ColorSystemBlockRenderer::class,
                CtaBlockRenderer::class,
                CtaSandboxBlockRenderer::class,
                CustomSectionBlockRenderer::class,
                DocumentsBlockRenderer::class,
                FaqBlockRenderer::class,
                FeaturesBlockRenderer::class,
                FeaturesCardsBlockRenderer::class,
                FormBlockRenderer::class,
                GalleryBlockRenderer::class,
                HeroSectionBlockRenderer::class,
                HeroShowcaseBlockRenderer::class,
                ImageBlockRenderer::class,
                InteractiveShowcaseBlockRenderer::class,
                NewsletterBlockRenderer::class,
                PortfolioShowcaseBlockRenderer::class,
                PostsBlockRenderer::class,
                SectionReferenceBlockRenderer::class,
                SliderBlockRenderer::class,
                StatsBlockRenderer::class,
                TextBlockRenderer::class,
            ]);
        });
        $this->app->scoped(ContentRenderer::class);
        $this->app->singleton(BlockViewComposer::class);

        // 2. Load Core helpers
        if (file_exists(__DIR__.'/Helpers/settings.php')) {
            require_once __DIR__.'/Helpers/settings.php';
        }

        if (file_exists(__DIR__.'/Helpers/pages.php')) {
            require_once __DIR__.'/Helpers/pages.php';
        }

        if (file_exists(__DIR__.'/Helpers/security.php')) {
            require_once __DIR__.'/Helpers/security.php';
        }

        // 3. Register Module Service Provider
        $this->app->register(ModuleServiceProvider::class);

        // 4. Register Dynamic Class Alias Autoloader for seamless App\* -> Celios\Core\* backwards-compatibility
        spl_autoload_register(function (string $class): void {
            $prefixes = [
                'App\\Providers\\' => 'Celios\\Core\\Providers\\',
                'App\\Console\\Commands\\' => 'Celios\\Core\\Console\\Commands\\',
                'App\\Models\\' => 'Celios\\Core\\Models\\',
                'App\\Filament\\' => 'Celios\\Core\\Filament\\',
                'App\\Services\\' => 'Celios\\Core\\Services\\',
                'App\\Enums\\' => 'Celios\\Core\\Enums\\',
                'App\\Observers\\' => 'Celios\\Core\\Observers\\',
                'App\\Notifications\\' => 'Celios\\Core\\Notifications\\',
                'App\\Support\\' => 'Celios\\Core\\Support\\',
                'App\\Jobs\\' => 'Celios\\Core\\Jobs\\',
                'App\\Policies\\' => 'Celios\\Core\\Policies\\',
                'App\\Http\\Controllers\\' => 'Celios\\Core\\Http\\Controllers\\',
                'App\\Http\\Middleware\\' => 'Celios\\Core\\Http\\Middleware\\',
                'App\\Http\\Requests\\Api\\' => 'Celios\\Core\\Http\\Requests\\Api\\',
                'App\\Http\\Resources\\' => 'Celios\\Core\\Http\\Resources\\',
            ];

            foreach ($prefixes as $appPrefix => $celiosPrefix) {
                if (str_starts_with($class, $appPrefix)) {
                    $targetClass = $celiosPrefix.substr($class, strlen($appPrefix));
                    if (class_exists($targetClass) || interface_exists($targetClass) || trait_exists($targetClass) || enum_exists($targetClass)) {
                        class_alias($targetClass, $class);
                    }

                    return;
                }
            }
        });

        // 4. Common Static Aliases
        if (! class_exists('App\Services\ModuleManager', false)) {
            class_alias(ModuleManager::class, 'App\Services\ModuleManager');
        }
        if (! enum_exists('App\Enums\DocumentAccessLevel', false)) {
            class_alias(DocumentAccessLevel::class, 'App\Enums\DocumentAccessLevel');
        }
        if (! enum_exists('App\Enums\PageType', false)) {
            class_alias(PageType::class, 'App\Enums\PageType');
        }
        if (! trait_exists('App\Filament\Traits\HasModuleToggle', false)) {
            class_alias(HasModuleToggle::class, 'App\Filament\Traits\HasModuleToggle');
        }
    }

    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        // 0. Admin/frontend styles, health checks, language switch and model observers
        if ($this->app->runningInConsole()) {
            $this->registerAssets();
        }
        $this->registerHealthChecks();
        $this->configureLanguageSwitch();
        $this->registerObservers();

        // 1. Load Core Migrations
        if (is_dir(__DIR__.'/../database/migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        // 2. Load Core Views
        if (is_dir(__DIR__.'/../resources/views')) {
            $this->loadViewsFrom(__DIR__.'/../resources/views', 'celios');
            $this->app['view']->addLocation(__DIR__.'/../resources/views');
        }

        // 2b. Boot Active Custom Theme (Prepends Theme View Path to Cascade)
        $this->app->make(ThemeManager::class)->boot();

        // 2c. Register <x-celios::content> & <x-celios::seo-head> Blade components & backwards-compatible block view composer
        Blade::component('celios::content', ContentComponent::class);
        Blade::component('celios::seo-head', SeoHeadComponent::class);
        $this->app['view']->composer(
            ['components.blocks.*', 'celios::components.blocks.*'],
            BlockViewComposer::class
        );

        // 3. Load Core Translations
        if (is_dir(__DIR__.'/../lang')) {
            $this->loadTranslationsFrom(__DIR__.'/../lang', 'celios');
            $this->loadJsonTranslationsFrom(__DIR__.'/../lang');
            if (method_exists($this->app['translator']->getLoader(), 'addPath')) {
                $this->app['translator']->getLoader()->addPath(__DIR__.'/../lang');
            }
        }

        // 3b. Register Core Middleware Aliases & Ensure Core Web/API Middleware + CSRF Exemptions
        $router = $this->app['router'];
        $router->aliasMiddleware('module', EnsureModuleEnabled::class);
        $router->aliasMiddleware('admin.access', AdminAccess::class);
        $router->aliasMiddleware('user.active', EnsureUserIsActive::class);
        if (class_exists(RoleMiddleware::class)) {
            $router->aliasMiddleware('role', RoleMiddleware::class);
            $router->aliasMiddleware('permission', PermissionMiddleware::class);
        }

        $middlewareGroups = $router->getMiddlewareGroups();
        if (! in_array(LocalizationMiddleware::class, $middlewareGroups['web'] ?? [], true)) {
            $router->pushMiddlewareToGroup('web', LocalizationMiddleware::class);
        }
        if (! in_array(SecurityHeadersMiddleware::class, $middlewareGroups['web'] ?? [], true)) {
            $router->pushMiddlewareToGroup('web', SecurityHeadersMiddleware::class);
        }
        if (! in_array(HandleCmsRedirects::class, $middlewareGroups['web'] ?? [], true)) {
            $router->pushMiddlewareToGroup('web', HandleCmsRedirects::class);
        }
        if (! in_array(ApiLocalizationMiddleware::class, $middlewareGroups['api'] ?? [], true)) {
            $router->pushMiddlewareToGroup('api', ApiLocalizationMiddleware::class);
        }
        if (! in_array(SecurityHeadersMiddleware::class, $middlewareGroups['api'] ?? [], true)) {
            $router->pushMiddlewareToGroup('api', SecurityHeadersMiddleware::class);
        }

        if (class_exists(PreventRequestForgery::class)) {
            PreventRequestForgery::except([
                'payments/webhook/*',
                'newsletter/unsubscribe-rfc/*',
            ]);
        }
        if (class_exists(VerifyCsrfToken::class)) {
            VerifyCsrfToken::except([
                'payments/webhook/*',
                'newsletter/unsubscribe-rfc/*',
            ]);
        }

        if (class_exists(Livewire::class)) {
            Livewire::componentHook(EnsureModuleEnabledHook::class);
        }

        // 4. Load Core API & Web Routes (respect route cache, defer CMS catch-all until after host/module routes)
        if (! $this->app->routesAreCached()) {
            if (file_exists(__DIR__.'/../routes/api.php')) {
                Route::prefix('api')
                    ->middleware('api')
                    ->group(__DIR__.'/../routes/api.php');
            }

            if (file_exists(__DIR__.'/../routes/web.php')) {
                Route::middleware('web')
                    ->group(__DIR__.'/../routes/web.php');
            }

            $this->app->booted(function (): void {
                if ($this->app->routesAreCached()) {
                    return;
                }

                $configuredLocales = array_keys(config('locales.available', [
                    'sr' => 'Srpski',
                    'en' => 'English',
                    'it' => 'Italiano',
                ]));
                $localePattern = implode('|', array_map(
                    static fn (string $code): string => preg_quote($code, '/'),
                    array_filter($configuredLocales)
                )) ?: 'sr|en|it';

                Route::middleware('web')->group(function () use ($localePattern): void {
                    Route::get('/', [CmsPageController::class, 'home'])->name('cms.home');
                    Route::get('/{locale}/{slug?}', [CmsPageController::class, 'render'])
                        ->where('locale', $localePattern)
                        ->where('slug', '.*')
                        ->name('cms.page.localized');
                    Route::fallback([CmsPageController::class, 'fallback'])->name('cms.page');
                });
            });
        }

        // 6. Superadmin Gate Authorization & Core Policies
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Brand::class, BrandPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        if (class_exists(CuratorMedia::class)) {
            Gate::policy(CuratorMedia::class, MediaPolicy::class);
        }
        Gate::policy(Section::class, SectionPolicy::class);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(PageRevision::class, PageRevisionPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(MenuItem::class, MenuItemPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(DocumentCategory::class, DocumentCategoryPolicy::class);
        Gate::policy(Form::class, FormPolicy::class);
        Gate::policy(FormSubmission::class, FormSubmissionPolicy::class);
        Gate::policy(NewsletterCampaign::class, NewsletterCampaignPolicy::class);
        Gate::policy(NewsletterSubscriber::class, NewsletterSubscriberPolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Redirect::class, RedirectPolicy::class);

        Gate::before(function ($user, string $ability, array $arguments = []) {
            // Defer User and Role checks to UserPolicy / RolePolicy so self-deletion,
            // super_admin protection, and system-role deletion invariants are always enforced.
            $target = $arguments[0] ?? null;
            if (
                $target instanceof User
                || $target === User::class
                || $target instanceof Role
                || $target === Role::class
            ) {
                return null;
            }

            if (is_object($user) && method_exists($user, 'hasRole')) {
                return ($user->hasRole('super_admin') || $user->hasRole('super-admin')) ? true : null;
            }

            return null;
        });

        // 7. Security Event Auditing Subscriber & Octane / Request Lifecycle Cleanup
        Event::subscribe(SecurityEventSubscriber::class);

        $resetPerRequestState = static function (): void {
            Setting::forgetMemo();
            Brand::clearResolvedInstances();
            Redirect::clearResolvedInstances();
        };

        $this->app->terminating($resetPerRequestState);

        if (class_exists('Laravel\\Octane\\Events\\RequestTerminated')) {
            Event::listen('Laravel\\Octane\\Events\\RequestTerminated', $resetPerRequestState);
        }

        // 8. Security Rate Limiters
        RateLimiter::for('api-login', function (Request $request) {
            $rawEmail = $request->input('email');
            $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
            $ip = (string) $request->ip();

            $limits = [
                Limit::perMinute(5)->by($ip.'|'.$email),
                Limit::perMinute(20)->by('ip:'.$ip),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(10)->by('email:'.$email);
            }

            return $limits;
        });

        RateLimiter::for('form-submissions', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('newsletter-subscribe', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('passkeys-options', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('payments-checkout', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // 9. Blade Directives
        Blade::directive('nonce', function () {
            return '<?php echo app()->has("csp-nonce") ? \'nonce="\' . e(app("csp-nonce")) . \'"\' : ""; ?>';
        });

        // 10. Publishable assets, views, translations, and configs
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCeliosCommand::class,
                UpdateCeliosCommand::class,
                CeliosAssetsCommand::class,
                GenerateSitemapCommand::class,
                MakeModuleCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/modules.php' => config_path('modules.php'),
                __DIR__.'/../config/locales.php' => config_path('locales.php'),
                __DIR__.'/../config/sitemap.php' => config_path('sitemap.php'),
                __DIR__.'/../config/security.php' => config_path('security.php'),
                __DIR__.'/../config/celios.php' => config_path('celios.php'),
            ], 'celios-config');

            // Thin, project-owned CSS entry points. Celios styles are pulled in through the
            // generated celios.css files (php artisan celios:assets) and are never copied.
            $this->publishes([
                __DIR__.'/../stubs/admin-theme.css.stub' => resource_path('css/filament/admin/theme.css'),
                __DIR__.'/../stubs/app.css.stub' => resource_path('css/app.css'),
            ], 'celios-theme');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/celios'),
            ], 'celios-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath(),
            ], 'celios-lang');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'celios-migrations');
        }
    }

    /**
     * Register the admin (Filament) and frontend styles & Tailwind sources shipped by Celios core.
     * Modules add their own styles via app(CeliosAssets::class) in their ServiceProviders.
     */
    protected function registerAssets(): void
    {
        $assets = $this->app->make(CeliosAssets::class);

        // Admin: Filament base theme first, then plugin CSS, Celios styles last (they override).
        if ($filamentTheme = CeliosAssets::vendorPath('filament/filament', 'resources/css/theme.css')) {
            $assets->adminStyle($filamentTheme, 0);
        }

        if ($curatorCss = CeliosAssets::vendorPath('awcodes/filament-curator', 'resources/css/plugin.css')) {
            $assets->adminStyle($curatorCss, 10);
        }

        $assets->adminStyle(__DIR__.'/../resources/css/admin/celios-admin.css', 100);

        // Admin & Frontend: Tailwind sources of every Celios package / module in this installation.
        foreach (CeliosAssets::packageRoots() as $root) {
            $assets->adminSource($root.'/*/resources/views/**/*.blade.php');
            $assets->adminSource($root.'/*/src/**/*.php');
            $assets->adminSource($root.'/*/Filament/**/*.php');
            $assets->adminSource($root.'/*/Resources/views/**/*.blade.php');

            $assets->frontendSource($root.'/*/resources/views/**/*.blade.php');
            $assets->frontendSource($root.'/*/Resources/views/**/*.blade.php');
            $assets->frontendSource($root.'/*/src/**/*.php');
        }

        if (is_dir(base_path('themes'))) {
            $assets->frontendSource(base_path('themes/**/*.blade.php'));
        }

        $assets->adminSource(base_path('app/Providers/Filament/**/*'));
        $assets->adminSource(base_path('app/Filament/**/*'));
        $assets->adminSource(resource_path('views/**/*.blade.php'));

        foreach ([
            'filament/filament' => '../**/*.blade.php',
            'awcodes/filament-curator' => 'resources/**/*.blade.php',
            'bezhansalleh/filament-shield' => 'resources/**/*.blade.php',
            'bezhansalleh/filament-language-switch' => 'resources/**/*.blade.php',
        ] as $package => $glob) {
            if ($base = CeliosAssets::vendorPath($package)) {
                $assets->adminSource(
                    $package === 'filament/filament' ? dirname($base).'/**/*.blade.php' : $base.'/'.$glob
                );
            }
        }

        // Frontend: theme variables ([data-frontend-theme]) and ambient logo backlight.
        $assets->frontendStyle(__DIR__.'/../resources/css/frontend/celios-themes.css', 100);
    }

    protected function registerHealthChecks(): void
    {
        if (! config('celios.health.enabled', true) || ! class_exists(Health::class)) {
            return;
        }

        $checks = [
            DatabaseCheck::new(),
            UsedDiskSpaceCheck::new()
                ->warnWhenUsedSpaceIsAbovePercentage((int) config('celios.health.disk_warn_percentage', 70))
                ->failWhenUsedSpaceIsAbovePercentage((int) config('celios.health.disk_fail_percentage', 90)),
            DebugModeCheck::new(),
            EnvironmentCheck::new(),
        ];

        if ($pingUrl = config('celios.health.ping_url')) {
            $checks[] = PingCheck::new()->url($pingUrl)->label('Internet Connection');
        }

        if (class_exists(CpuLoadCheck::class) && PHP_OS_FAMILY === 'Linux') {
            $checks[] = CpuLoadCheck::new()
                ->failWhenLoadIsHigherInTheLast15Minutes((float) config('celios.health.cpu_load_max_15m', 2));
        }

        Health::checks($checks);
    }

    protected function configureLanguageSwitch(): void
    {
        if (! class_exists(LanguageSwitch::class)) {
            return;
        }

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(fn () => active_locale_codes())
                ->labels(fn () => active_locales())
                ->circular();
        });

        // Ensure Filament admin Livewire updates (/livewire/update) preserve the selected
        // LanguageSwitch locale instead of falling back to the default app/frontend locale.
        if (class_exists(Livewire::class)
            && class_exists(SwitchLanguageLocale::class)) {
            Livewire::addPersistentMiddleware([
                SwitchLanguageLocale::class,
            ]);
        }
    }

    protected function registerObservers(): void
    {
        $this->registerContentCacheObservers();

        if (! config('celios.observers.enabled', true)) {
            return;
        }

        Page::observe(SitemapObserver::class);
        Post::observe(SitemapObserver::class);
        Category::observe(SitemapObserver::class);
        Setting::observe(SitemapObserver::class);
    }

    protected function registerContentCacheObservers(): void
    {
        Section::observe(ContentCacheObserver::class);
        Post::observe(ContentCacheObserver::class);
        Category::observe(ContentCacheObserver::class);
        Document::observe(ContentCacheObserver::class);
        DocumentCategory::observe(ContentCacheObserver::class);
        Form::observe(ContentCacheObserver::class);
        Media::observe(ContentCacheObserver::class);
    }
}
