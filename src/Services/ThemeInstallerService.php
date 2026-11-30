<?php

namespace Celios\Core\Services;

use Celios\Core\Contracts\ThemeInterface;
use Celios\Core\Themes\JsonTheme;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

class ThemeInstallerService
{
    /**
     * Safe static extensions allowed to be published to public/themes/{id}/assets.
     *
     * @var array<int, string>
     */
    protected const PUBLIC_ASSET_EXTENSIONS = [
        'css', 'map',
        'js', 'mjs',
        'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'avif',
        'woff', 'woff2', 'ttf', 'eot', 'otf',
        'mp4', 'webm',
    ];

    public function __construct(
        protected ThemeManager $themeManager
    ) {}

    /**
     * Installs a theme from an uploaded ZIP archive or local path.
     *
     * @return array{success: bool, message: string, theme: ?ThemeInterface}
     */
    public function installFromZip(UploadedFile|string $zipFile): array
    {
        $filePath = $zipFile instanceof UploadedFile ? $zipFile->getRealPath() : $zipFile;

        if (! $filePath || ! file_exists($filePath)) {
            return [
                'success' => false,
                'message' => 'Uploaded zip file not found.',
                'theme' => null,
            ];
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return [
                'success' => false,
                'message' => 'Unable to open ZIP archive. Please ensure it is a valid zip file.',
                'theme' => null,
            ];
        }

        // 1. Security scan: Traversal, symlinks, zip-bomb limits, path whitelist & malicious code detection
        $scan = $this->validateArchiveSecurity($zip);
        if (! $scan['valid']) {
            $zip->close();

            return [
                'success' => false,
                'message' => $scan['message'] ?? 'Security scan failed.',
                'theme' => null,
            ];
        }

        $manifestEntry = $scan['manifestEntry'];

        // 2. Read and validate manifest
        $manifestContent = $zip->getFromName($manifestEntry);
        $manifest = json_decode((string) $manifestContent, true);

        if (! is_array($manifest) || empty($manifest['name'])) {
            $zip->close();

            return [
                'success' => false,
                'message' => 'Invalid theme.json: theme must have at least a valid "name".',
                'theme' => null,
            ];
        }

        $rawManifestId = isset($manifest['id']) ? trim((string) $manifest['id']) : '';
        if ($rawManifestId !== '' && ! preg_match('/^[a-z0-9_-]+$/i', $rawManifestId)) {
            $zip->close();

            return [
                'success' => false,
                'message' => 'Invalid theme identifier in theme.json. Only letters, numbers, hyphens, and underscores are allowed.',
                'theme' => null,
            ];
        }

        if (isset($manifest['view_path'])) {
            $rawViewPath = (string) $manifest['view_path'];
            if (
                str_contains($rawViewPath, "\0")
                || str_contains($rawViewPath, '..')
                || str_contains($rawViewPath, '\\')
                || str_starts_with($rawViewPath, '/')
                || ! preg_match('/^[a-z0-9_\/-]+$/i', trim($rawViewPath, '/'))
            ) {
                $zip->close();

                return [
                    'success' => false,
                    'message' => 'Invalid view_path in theme.json.',
                    'theme' => null,
                ];
            }
        }

        $themeId = $rawManifestId !== '' ? strtolower($rawManifestId) : Str::slug((string) $manifest['name'], '_');

        if ($themeId === '' || $themeId === 'default' || ! preg_match('/^[a-z0-9_-]+$/', $themeId)) {
            $zip->close();

            return [
                'success' => false,
                'message' => $themeId === 'default'
                    ? 'Theme ID "default" is reserved for the core system theme.'
                    : 'Invalid theme identifier in theme.json.',
                'theme' => null,
            ];
        }

        // 3. Extract to themes/{themeId}
        $themesRoot = base_path('themes');
        if (! File::isDirectory($themesRoot)) {
            File::makeDirectory($themesRoot, 0755, true);
        }

        $targetDir = $themesRoot.'/'.$themeId;
        File::ensureDirectoryExists($targetDir);
        $realTargetDir = realpath($targetDir);

        if ($realTargetDir === false) {
            $zip->close();

            return [
                'success' => false,
                'message' => 'Unable to resolve target theme directory.',
                'theme' => null,
            ];
        }

        $prefixToRemove = dirname($manifestEntry);
        if ($prefixToRemove === '.' || $prefixToRemove === '') {
            $prefixToRemove = '';
        } else {
            $prefixToRemove = rtrim($prefixToRemove, '/\\').'/';
        }

        // Extract files individually to handle nested folders cleanly with strict containment
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);

            if ($prefixToRemove !== '' && ! str_starts_with($entryName, $prefixToRemove)) {
                continue;
            }

            $relativeSubPath = $prefixToRemove !== '' ? substr($entryName, strlen($prefixToRemove)) : $entryName;
            $relativeSubPath = ltrim($relativeSubPath, '/');
            if ($relativeSubPath === '') {
                continue;
            }

            $destPath = $realTargetDir.'/'.$relativeSubPath;

            if (str_ends_with($entryName, '/')) {
                File::ensureDirectoryExists($destPath);
                $resolved = realpath($destPath);
                if ($resolved === false || ! str_starts_with($resolved, $realTargetDir)) {
                    $zip->close();
                    File::deleteDirectory($targetDir);

                    return [
                        'success' => false,
                        'message' => 'Security warning: Extracted directory escaped theme root.',
                        'theme' => null,
                    ];
                }
            } else {
                $dir = dirname($destPath);
                File::ensureDirectoryExists($dir);
                $resolvedDir = realpath($dir);
                if ($resolvedDir === false || ($resolvedDir !== $realTargetDir && ! str_starts_with($resolvedDir, $realTargetDir.DIRECTORY_SEPARATOR))) {
                    $zip->close();
                    File::deleteDirectory($targetDir);

                    return [
                        'success' => false,
                        'message' => 'Security warning: Extracted file escaped theme root.',
                        'theme' => null,
                    ];
                }

                file_put_contents($resolvedDir.DIRECTORY_SEPARATOR.basename($destPath), (string) $zip->getFromIndex($i));
            }
        }

        $zip->close();

        // 4. Publish only safe static public assets to public/themes/{themeId}
        $this->publishThemeAssets($targetDir, $themeId);

        // 5. Instantiate and register
        try {
            $theme = new JsonTheme($targetDir);
            $this->themeManager->register($theme);

            return [
                'success' => true,
                'message' => "Theme '{$theme->getName()}' installed successfully!",
                'theme' => $theme,
            ];
        } catch (\Throwable $e) {
            File::deleteDirectory($targetDir);
            File::deleteDirectory(public_path("themes/{$themeId}"));

            return [
                'success' => false,
                'message' => "Theme files extracted, but could not be loaded: {$e->getMessage()}",
                'theme' => null,
            ];
        }
    }

    /**
     * Publishes ONLY safe static theme assets and screenshot to public/themes/{themeId}.
     * Never copies .php, .blade.php, dotfiles, or arbitrary executable scripts into public/.
     */
    public function publishThemeAssets(string $themeDir, string $themeId): void
    {
        $publicDir = public_path("themes/{$themeId}");

        if (File::isDirectory($publicDir)) {
            File::deleteDirectory($publicDir);
        }

        File::ensureDirectoryExists($publicDir);

        $sourceAssets = $themeDir.'/assets';
        if (File::isDirectory($sourceAssets)) {
            $realSourceAssets = realpath($sourceAssets);
            foreach (File::allFiles($sourceAssets) as $file) {
                $filename = $file->getFilename();
                $lowerName = strtolower($filename);

                // Never allow dotfiles, PHP, or Blade files in public webroot
                if (str_starts_with($filename, '.') || str_ends_with($lowerName, '.php')) {
                    continue;
                }

                $ext = strtolower($file->getExtension());
                if (! in_array($ext, self::PUBLIC_ASSET_EXTENSIONS, true)) {
                    continue;
                }

                if ($ext === 'svg' && $this->svgContainsDangerousContent((string) File::get($file->getRealPath()))) {
                    continue;
                }

                $relative = ltrim(str_replace((string) $realSourceAssets, '', (string) $file->getRealPath()), '/\\');
                $dest = $publicDir.'/assets/'.$relative;
                File::ensureDirectoryExists(dirname($dest));
                File::copy($file->getRealPath(), $dest);
            }
        }

        // Copy screenshot.png if present and verified as a real image
        if (File::exists($themeDir.'/screenshot.png') && @getimagesize($themeDir.'/screenshot.png') !== false) {
            File::copy($themeDir.'/screenshot.png', $publicDir.'/screenshot.png');
        }
    }

    /**
     * Deletes an installed local theme.
     */
    public function deleteTheme(string $themeId): array
    {
        if (empty($themeId) || ! preg_match('/^[a-z0-9_-]+$/i', $themeId)) {
            return [
                'success' => false,
                'message' => 'Invalid theme identifier.',
            ];
        }

        $sanitizedId = strtolower($themeId);

        if ($sanitizedId === 'default') {
            return [
                'success' => false,
                'message' => __('themes.cannot_delete_default_theme'),
            ];
        }

        if ($this->themeManager->getActiveTheme()->getId() === $sanitizedId) {
            return [
                'success' => false,
                'message' => __('themes.cannot_delete_active_theme'),
            ];
        }

        $themePath = base_path("themes/{$sanitizedId}");
        if (File::isDirectory($themePath)) {
            File::deleteDirectory($themePath);
        }

        $publicPath = public_path("themes/{$sanitizedId}");
        if (File::isDirectory($publicPath)) {
            File::deleteDirectory($publicPath);
        }

        $this->themeManager->unregister($sanitizedId);

        return [
            'success' => true,
            'message' => __('themes.theme_deleted', ['theme' => $sanitizedId]),
        ];
    }

    /**
     * Validates security of a theme ZIP archive before extraction.
     * Enforces zip-bomb limits, symlink rejection, traversal checks, strict path/extension allowlists,
     * Blade upload policy, SVG XSS checks, and static code analysis.
     *
     * @return array{valid: bool, message?: string, manifestEntry?: string}
     */
    public function validateArchiveSecurity(ZipArchive $zip): array
    {
        $maxFiles = (int) config('security.themes.max_files', 200);
        $maxFileSize = (int) config('security.themes.max_file_size_bytes', 5 * 1024 * 1024);
        $maxTotalSize = (int) config('security.themes.max_total_size_bytes', 25 * 1024 * 1024);
        $allowBladeUploads = (bool) config('security.themes.allow_blade_uploads', false);

        if ($zip->numFiles > $maxFiles) {
            return [
                'valid' => false,
                'message' => "Security warning: ZIP archive exceeds maximum allowed file count ({$maxFiles}).",
            ];
        }

        $allowedExtensions = [
            'json', 'md', 'txt',
            'css', 'scss', 'sass', 'less', 'map',
            'js', 'mjs', 'cjs', 'ts',
            'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'avif',
            'woff', 'woff2', 'ttf', 'eot', 'otf',
            'mp4', 'webm',
        ];

        $dangerousPatterns = [
            'raw_php_tag' => '/<\?(?:php|=|\s)/i',
            'system_execution' => '/\b(shell_exec|exec|system|passthru|proc_open|popen|pcntl_exec|dl)\s*\(/i',
            'code_evaluation' => '/\b(eval|assert|create_function|call_user_func|call_user_func_array|unserialize|preg_replace_callback)\s*\(/i',
            'file_manipulation' => '/\b(unlink|rmdir|chmod|chown|file_put_contents|file_get_contents|fopen|fwrite|fputs|readfile|copy|rename|move_uploaded_file|mkdir|symlink|link|glob|scandir)\s*\(/i',
            'file_inclusion' => '/(?<!@)\b(include|include_once|require|require_once)\s*(?:\(|[\'"])/i',
            'network_sockets' => '/\b(fsockopen|pfsockopen|stream_socket_client|curl_exec|curl_multi_exec|curl_init|mail)\s*\(/i',
            'framework_escape' => '/\b(Process|Artisan|DB|Schema|Storage|File|Http|ReflectionFunction|ReflectionMethod|ReflectionClass)\s*::/i',
            'env_config_tamper' => '/\b(env|getenv|putenv|ini_set|ini_alter)\s*\(/i',
            'dynamic_callable' => '/\$[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*\s*\(/',
            'backtick_execution' => '/`[^`\r\n]{2,}`/',
        ];

        $manifestEntry = null;
        $totalUncompressedSize = 0;

        // First pass: locate theme.json and enforce archive-level constraints
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            $stat = $zip->statIndex($i);

            // Reject null bytes, backslashes, absolute paths, and traversal segments
            if (
                str_contains($filename, "\0")
                || str_contains($filename, '\\')
                || str_contains($filename, '..')
                || str_starts_with($filename, '/')
            ) {
                return [
                    'valid' => false,
                    'message' => 'Security warning: ZIP contains illegal directory traversal paths.',
                ];
            }

            // Reject symbolic links encoded in UNIX external attributes (0120000)
            if (is_array($stat) && isset($stat['external_attributes'])) {
                $unixMode = ($stat['external_attributes'] >> 16) & 0xF000;
                if ($unixMode === 0xA000) {
                    return [
                        'valid' => false,
                        'message' => "Security warning: Symbolic link '{$filename}' is not allowed in theme archives.",
                    ];
                }
            }

            if (is_array($stat) && isset($stat['size'])) {
                $entrySize = (int) $stat['size'];
                if ($entrySize > $maxFileSize) {
                    return [
                        'valid' => false,
                        'message' => "Security warning: File '{$filename}' exceeds maximum allowed uncompressed size.",
                    ];
                }
                $totalUncompressedSize += $entrySize;
                if ($totalUncompressedSize > $maxTotalSize) {
                    return [
                        'valid' => false,
                        'message' => 'Security warning: ZIP archive exceeds maximum allowed total uncompressed size.',
                    ];
                }
            }

            if (basename($filename) === 'theme.json' && ! str_ends_with($filename, '/')) {
                $manifestEntry = $filename;
            }
        }

        if (! $manifestEntry) {
            return [
                'valid' => false,
                'message' => 'Invalid theme archive: theme.json manifest was not found.',
            ];
        }

        $prefix = dirname($manifestEntry);
        $prefix = ($prefix === '.' || $prefix === '') ? '' : rtrim($prefix, '/').'/';

        $manifestData = json_decode((string) $zip->getFromName($manifestEntry), true);
        $viewsDirPrefix = 'views/';
        if (is_array($manifestData) && isset($manifestData['view_path'])) {
            $rawViewPath = (string) $manifestData['view_path'];
            if (
                str_contains($rawViewPath, "\0")
                || str_contains($rawViewPath, '..')
                || str_contains($rawViewPath, '\\')
                || str_starts_with($rawViewPath, '/')
            ) {
                return [
                    'valid' => false,
                    'message' => 'Security warning: Invalid view_path in theme.json.',
                ];
            }
            $trimmedViewPath = trim(strtolower($rawViewPath), '/');
            $viewsDirPrefix = $trimmedViewPath !== '' ? $trimmedViewPath.'/' : '';
        }

        // Second pass: validate relative paths, extensions, Blade policies, and file contents
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);

            if (str_ends_with($filename, '/')) {
                continue;
            }

            $baseName = basename($filename);

            // Disallow hidden files / dotfiles (except .gitignore / .gitkeep)
            if (str_starts_with($baseName, '.') && ! in_array($baseName, ['.gitignore', '.gitkeep'], true)) {
                return [
                    'valid' => false,
                    'message' => "Security warning: Prohibited hidden file '{$filename}' in ZIP archive.",
                ];
            }

            $relativePath = ($prefix !== '' && str_starts_with($filename, $prefix))
                ? substr($filename, strlen($prefix))
                : $filename;
            $relativeLower = strtolower(ltrim($relativePath, '/'));
            $lowerName = strtolower($filename);

            $isBlade = str_ends_with($lowerName, '.blade.php');
            $inViewsDir = $viewsDirPrefix !== '' && str_starts_with($relativeLower, $viewsDirPrefix);

            if ($inViewsDir && ! $isBlade) {
                return [
                    'valid' => false,
                    'message' => "Security violation: Only .blade.php templates are permitted inside the views directory ('{$filename}').",
                ];
            }

            if ($isBlade) {
                // Blade templates are strictly forbidden outside views/ (especially never in assets/)
                if (! $inViewsDir) {
                    return [
                        'valid' => false,
                        'message' => "Security violation: Blade template '{$filename}' is only permitted inside the views/ directory.",
                    ];
                }

                if (! $allowBladeUploads) {
                    return [
                        'valid' => false,
                        'message' => 'Security policy: Uploading executable .blade.php templates via ZIP is disabled. Deploy Blade themes via Composer/Git or enable SECURITY_THEMES_ALLOW_BLADE_UPLOADS.',
                    ];
                }

                $content = (string) $zip->getFromIndex($i);
                foreach ($dangerousPatterns as $pattern) {
                    if (preg_match($pattern, $content, $matches)) {
                        $matchedCode = trim($matches[0]);

                        return [
                            'valid' => false,
                            'message' => "Security violation: File '{$filename}' contains prohibited function or execution syntax '{$matchedCode}'.",
                        ];
                    }
                }

                continue;
            }

            $ext = pathinfo($lowerName, PATHINFO_EXTENSION);
            if (! in_array($ext, $allowedExtensions, true)) {
                return [
                    'valid' => false,
                    'message' => "Security violation: Disallowed file extension '.{$ext}' in '{$filename}'.",
                ];
            }

            if ($ext === 'svg') {
                $svgContent = (string) $zip->getFromIndex($i);
                if ($this->svgContainsDangerousContent($svgContent)) {
                    return [
                        'valid' => false,
                        'message' => "Security violation: SVG file '{$filename}' contains potentially executable script content.",
                    ];
                }
            }
        }

        return [
            'valid' => true,
            'manifestEntry' => $manifestEntry,
        ];
    }

    protected function svgContainsDangerousContent(string $content): bool
    {
        if (preg_match('/<\s*(?:[a-z0-9_-]+:)?(script|foreignObject|iframe|object|embed|animate|set|handler)\b|on[a-z]+\s*=|javascript\s*:|vbscript\s*:/i', $content) === 1) {
            return true;
        }

        $previousState = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument;
            if (! @$dom->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                return true;
            }

            $forbiddenElements = [
                'script', 'foreignobject', 'iframe', 'object', 'embed',
                'animate', 'set', 'animatemotion', 'animatetransform', 'handler', 'listener',
            ];

            foreach ($dom->getElementsByTagName('*') as $element) {
                $localName = strtolower($element->localName);
                if (in_array($localName, $forbiddenElements, true)) {
                    return true;
                }

                if ($element->hasAttributes()) {
                    foreach ($element->attributes as $attr) {
                        $attrLocal = strtolower($attr->localName);
                        $normalizedVal = preg_replace('/[\x00-\x20]+/', '', (string) $attr->value) ?? '';

                        if (str_starts_with($attrLocal, 'on')) {
                            return true;
                        }

                        if (
                            in_array($attrLocal, ['href', 'src', 'xlink:href', 'action', 'formaction'], true)
                            && preg_match('/^(javascript|vbscript|data):/i', $normalizedVal) === 1
                        ) {
                            return true;
                        }

                        if (
                            $attrLocal === 'style'
                            && preg_match('/(javascript|vbscript|expression|@import|url\s*\(|\\\\|\/\*)/i', (string) $attr->value) === 1
                        ) {
                            return true;
                        }
                    }
                }
            }

            return false;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
        }
    }

    /**
     * Generates and returns the path to the bundled Starter Theme Kit ZIP.
     */
    public function getStarterKitZipPath(): string
    {
        $sourceDir = __DIR__.'/../../resources/starter-theme';
        $targetZip = storage_path('app/celios-starter-theme.zip');

        File::ensureDirectoryExists(dirname($targetZip));

        $zip = new ZipArchive;
        if ($zip->open($targetZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            if (File::isDirectory($sourceDir)) {
                $files = File::allFiles($sourceDir);
                foreach ($files as $file) {
                    $relative = $file->getRelativePathname();
                    $zip->addFile($file->getRealPath(), 'starter-theme/'.$relative);
                }
            }
            $zip->close();
        }

        return $targetZip;
    }
}
