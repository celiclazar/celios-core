<?php

namespace Celios\Core\Support\Assets;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;

/**
 * Registry of CSS entry points and Tailwind @source globs contributed by Celios packages.
 *
 * Packages register their styles here (typically in a ServiceProvider's boot method when
 * running in console). `php artisan celios:assets` turns the registry into generated CSS
 * files inside the host application so styles shipped in packages reach every project
 * through `composer update` + `celios:update` without copying files by hand.
 */
class CeliosAssets
{
    public const ADMIN = 'admin';

    public const FRONTEND = 'frontend';

    /**
     * @var array<string, array<string, array{path: string, priority: int}>>
     */
    protected array $imports = [
        self::ADMIN => [],
        self::FRONTEND => [],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    protected array $sources = [
        self::ADMIN => [],
        self::FRONTEND => [],
    ];

    /**
     * Register a CSS file to be @import-ed into the admin (Filament) theme.
     * Lower priority is imported first. Filament base = 0, plugins = 10, modules = 50, Celios core = 100.
     */
    public function adminStyle(string $path, int $priority = 50): static
    {
        return $this->addImport(self::ADMIN, $path, $priority);
    }

    /**
     * Register a Tailwind @source glob for the admin (Filament) theme.
     */
    public function adminSource(string $glob): static
    {
        return $this->addSource(self::ADMIN, $glob);
    }

    /**
     * Register a CSS file to be @import-ed into the frontend stylesheet (resources/css/app.css).
     */
    public function frontendStyle(string $path, int $priority = 50): static
    {
        return $this->addImport(self::FRONTEND, $path, $priority);
    }

    /**
     * Register a Tailwind @source glob for the frontend stylesheet.
     */
    public function frontendSource(string $glob): static
    {
        return $this->addSource(self::FRONTEND, $glob);
    }

    /**
     * @return array<int, string> Absolute paths, ordered by priority.
     */
    public function imports(string $target): array
    {
        $imports = array_values($this->imports[$target] ?? []);

        $indexed = array_map(fn ($item, $i) => [$item, $i], $imports, array_keys($imports));
        usort($indexed, fn ($a, $b) => [$a[0]['priority'], $a[1]] <=> [$b[0]['priority'], $b[1]]);

        return array_map(fn ($pair) => $pair[0]['path'], $indexed);
    }

    /**
     * @return array<int, string>
     */
    public function sources(string $target): array
    {
        return array_values($this->sources[$target] ?? []);
    }

    /**
     * Resolve a path inside an installed Composer package, or null when it is not installed.
     */
    public static function vendorPath(string $package, string $relative = ''): ?string
    {
        $base = null;

        try {
            if (InstalledVersions::isInstalled($package)) {
                $base = InstalledVersions::getInstallPath($package);
            }
        } catch (\Throwable) {
            $base = null;
        }

        $base ??= base_path('vendor/'.$package);

        if (! $base || ! File::exists($base)) {
            return null;
        }

        $path = rtrim(realpath($base) ?: $base, '/').($relative !== '' ? '/'.ltrim($relative, '/') : '');

        return $relative === '' || File::exists($path) || str_contains($relative, '*') ? $path : null;
    }

    /**
     * Directories that contain Celios packages / modules for the current installation
     * (`packages/` in the monorepo, `vendor/celios/` in projects, `Modules/` for local modules).
     *
     * @return array<int, string>
     */
    public static function packageRoots(): array
    {
        return array_values(array_filter(
            [base_path('packages'), base_path('vendor/celios'), base_path('Modules')],
            fn (string $dir) => File::isDirectory($dir)
        ));
    }

    protected function addImport(string $target, string $path, int $priority): static
    {
        if ($path === '' || ! File::exists($path)) {
            return $this;
        }

        $real = realpath($path) ?: $path;
        $this->imports[$target][$real] = ['path' => $real, 'priority' => $priority];

        return $this;
    }

    protected function addSource(string $target, string $glob): static
    {
        if ($glob !== '') {
            $this->sources[$target][$glob] = $glob;
        }

        return $this;
    }
}
