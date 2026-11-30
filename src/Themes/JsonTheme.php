<?php

namespace Celios\Core\Themes;

class JsonTheme extends AbstractTheme
{
    public function __construct(string $directoryPath)
    {
        $this->path = rtrim($directoryPath, '/\\');
        $manifestPath = $this->path.'/theme.json';

        if (! file_exists($manifestPath)) {
            throw new \InvalidArgumentException("theme.json not found in directory: {$this->path}");
        }

        $json = json_decode(file_get_contents($manifestPath), true);
        if (! is_array($json)) {
            throw new \InvalidArgumentException("Invalid JSON in theme.json: {$manifestPath}");
        }

        $rawId = (string) ($json['id'] ?? basename($this->path));
        if ($rawId === '' || ! preg_match('/^[a-z0-9_-]+$/i', $rawId)) {
            throw new \InvalidArgumentException("Invalid theme ID in theme.json: {$manifestPath}");
        }

        $this->id = $rawId;
        $this->name = (string) ($json['name'] ?? ucfirst($this->id));
        $this->description = (string) ($json['description'] ?? '');
        $this->version = (string) ($json['version'] ?? '1.0.0');
        $this->author = (string) ($json['author'] ?? 'Unknown');

        $realThemeRoot = realpath($this->path);
        if ($realThemeRoot === false) {
            throw new \InvalidArgumentException("Theme directory could not be resolved: {$this->path}");
        }

        if (isset($json['view_path'])) {
            $rawViewPath = (string) $json['view_path'];
            if (
                str_contains($rawViewPath, "\0")
                || str_contains($rawViewPath, '..')
                || str_contains($rawViewPath, '\\')
                || str_starts_with($rawViewPath, '/')
            ) {
                throw new \InvalidArgumentException("Invalid view_path in theme.json: {$manifestPath}");
            }

            $candidateViewPath = $realThemeRoot.'/'.ltrim($rawViewPath, '/');
            if (is_dir($candidateViewPath)) {
                $realViewPath = realpath($candidateViewPath);
                if (
                    $realViewPath === false
                    || ($realViewPath !== $realThemeRoot && ! str_starts_with($realViewPath, $realThemeRoot.DIRECTORY_SEPARATOR))
                ) {
                    throw new \InvalidArgumentException("Theme view_path escapes theme directory: {$manifestPath}");
                }
                $this->viewPath = $realViewPath;
            } else {
                $this->viewPath = $candidateViewPath;
            }
        } else {
            $this->viewPath = $realThemeRoot.'/views';
        }

        $this->menuLocations = (array) ($json['menu_locations'] ?? []);

        $sourceScreenshot = $realThemeRoot.'/screenshot.png';
        if (is_file($sourceScreenshot) && @getimagesize($sourceScreenshot) !== false) {
            $publicThemesBase = public_path('themes');
            if (! is_dir($publicThemesBase)) {
                @mkdir($publicThemesBase, 0755, true);
            }

            $realPublicBase = realpath($publicThemesBase);
            $publicDir = $publicThemesBase.'/'.$this->id;
            $publicFile = $publicDir.'/screenshot.png';

            if ($realPublicBase !== false) {
                if (! is_dir($publicDir)) {
                    @mkdir($publicDir, 0755, true);
                }
                $realPublicDir = realpath($publicDir);
                if ($realPublicDir !== false && str_starts_with($realPublicDir, $realPublicBase.DIRECTORY_SEPARATOR)) {
                    if (! file_exists($publicFile)) {
                        @copy($sourceScreenshot, $realPublicDir.'/screenshot.png');
                    }
                    $this->screenshotUrl = asset('themes/'.$this->id.'/screenshot.png');
                }
            }
        } elseif (isset($json['screenshot'])) {
            $rawScreenshot = trim((string) $json['screenshot']);
            $normalizedScreenshot = preg_replace('/[\x00-\x20]+/', '', $rawScreenshot) ?? '';
            if (
                $normalizedScreenshot !== ''
                && ! str_contains($normalizedScreenshot, '..')
                && (
                    preg_match('#^https?://#i', $normalizedScreenshot) === 1
                    || (str_starts_with($normalizedScreenshot, '/') && ! str_starts_with($normalizedScreenshot, '//'))
                )
            ) {
                $this->screenshotUrl = $rawScreenshot;
            }
        }
    }
}
