<?php

namespace Celios\Core\Support\Themes;

use Filament\Support\Colors\Color;

/**
 * Single source of truth for built-in (and package-registered) admin and frontend color palettes.
 *
 * Adding a new built-in theme only requires:
 *   1. Adding its entry here (+ translations in packages/core/lang/{locale}/themes.php)
 *   2. Adding its CSS variables/rules in packages/core/resources/css/admin/celios-admin.css
 *      and/or packages/core/resources/css/frontend/celios-themes.css.
 *
 * Projects and external packages can also register custom palettes from a ServiceProvider via
 * `app(ThemePaletteRegistry::class)->registerAdmin(...)` / `registerFrontend(...)`.
 */
class ThemePaletteRegistry
{
    public const DEFAULT_THEME = 'ocean';

    /**
     * Legacy theme ID aliases mapped to their canonical ID.
     *
     * @var array<string, string>
     */
    protected array $aliases = [
        'obsidian' => 'midnight',
    ];

    /**
     * @var array<string, array{label: string, colors: array<string, mixed>, dark_default: bool, force_dark: bool}>
     */
    protected array $adminPalettes = [];

    /**
     * @var array<string, array{label: string, dark: bool}>
     */
    protected array $frontendPalettes = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    protected function registerDefaults(): void
    {
        $this->registerAdmin('ocean', [
            'label' => 'themes.admin_theme_ocean',
            'colors' => [
                'primary' => Color::hex('#4474bf'),
                'gray' => Color::Slate,
                'secondary' => Color::hex('#3f6654'),
                'success' => Color::hex('#088557'),
            ],
            'dark_default' => false,
            'force_dark' => false,
        ]);

        $this->registerAdmin('emerald', [
            'label' => 'themes.admin_theme_emerald',
            'colors' => [
                'primary' => Color::hex('#059669'),
                'gray' => Color::Zinc,
                'secondary' => Color::hex('#0284c7'),
                'success' => Color::hex('#16a34a'),
            ],
            'dark_default' => false,
            'force_dark' => false,
        ]);

        $this->registerAdmin('midnight', [
            'label' => 'themes.admin_theme_midnight',
            'colors' => [
                'primary' => Color::hex('#7c3aed'),
                'gray' => Color::Neutral,
                'secondary' => Color::hex('#d97706'),
                'success' => Color::hex('#10b981'),
            ],
            'dark_default' => true,
            'force_dark' => true,
        ]);

        $this->registerAdmin('modern-builder', [
            'label' => 'themes.admin_theme_modern_builder',
            'colors' => [
                'primary' => Color::hex('#10b981'),
                'gray' => Color::Zinc,
                'secondary' => Color::hex('#34d399'),
                'success' => Color::hex('#10b981'),
            ],
            'dark_default' => true,
            'force_dark' => false,
        ]);

        $this->registerFrontend('ocean', [
            'label' => 'themes.frontend_theme_ocean',
            'dark' => false,
        ]);

        $this->registerFrontend('emerald', [
            'label' => 'themes.frontend_theme_emerald',
            'dark' => false,
        ]);

        $this->registerFrontend('midnight', [
            'label' => 'themes.frontend_theme_midnight',
            'dark' => true,
        ]);

        $this->registerFrontend('modern-builder', [
            'label' => 'themes.frontend_theme_modern_builder',
            'dark' => true,
        ]);
    }

    /**
     * @param  array{label: string, colors: array<string, mixed>, dark_default?: bool, force_dark?: bool}  $config
     */
    public function registerAdmin(string $id, array $config): static
    {
        $this->adminPalettes[$id] = [
            'label' => $config['label'],
            'colors' => $config['colors'],
            'dark_default' => (bool) ($config['dark_default'] ?? false),
            'force_dark' => (bool) ($config['force_dark'] ?? false),
        ];

        return $this;
    }

    /**
     * @param  array{label: string, dark?: bool}  $config
     */
    public function registerFrontend(string $id, array $config): static
    {
        $this->frontendPalettes[$id] = [
            'label' => $config['label'],
            'dark' => (bool) ($config['dark'] ?? false),
        ];

        return $this;
    }

    public function resolveId(string $id): string
    {
        return $this->aliases[$id] ?? $id;
    }

    /**
     * @return array<string, array{label: string, colors: array<string, mixed>, dark_default: bool, force_dark: bool}>
     */
    public function adminPalettes(): array
    {
        return $this->adminPalettes;
    }

    /**
     * @return array<string, array{label: string, dark: bool}>
     */
    public function frontendPalettes(): array
    {
        return $this->frontendPalettes;
    }

    /**
     * Options array for Filament Radio / Select inputs: [id => translated label].
     *
     * @return array<string, string>
     */
    public function adminOptions(): array
    {
        $options = [];
        foreach ($this->adminPalettes as $id => $palette) {
            $options[$id] = __($palette['label']);
        }

        return $options;
    }

    /**
     * Options array for Filament Radio / Select inputs: [id => translated label].
     *
     * @return array<string, string>
     */
    public function frontendOptions(): array
    {
        $options = [];
        foreach ($this->frontendPalettes as $id => $palette) {
            $options[$id] = __($palette['label']);
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    public function filamentColors(string $id): array
    {
        $resolved = $this->resolveId($id);

        return $this->adminPalettes[$resolved]['colors']
            ?? $this->adminPalettes[self::DEFAULT_THEME]['colors'];
    }

    public function isAdminDarkDefault(string $id): bool
    {
        $resolved = $this->resolveId($id);

        return (bool) ($this->adminPalettes[$resolved]['dark_default'] ?? false);
    }

    public function isAdminForceDark(string $id): bool
    {
        $resolved = $this->resolveId($id);

        return (bool) ($this->adminPalettes[$resolved]['force_dark'] ?? false);
    }

    public function isFrontendDark(string $id): bool
    {
        $resolved = $this->resolveId($id);

        return (bool) ($this->frontendPalettes[$resolved]['dark'] ?? false);
    }
}
