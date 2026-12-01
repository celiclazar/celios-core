<?php

namespace Celios\Core\Rendering\Support;

use Illuminate\Support\Facades\Storage;

readonly class BlockData
{
    /**
     * Legacy locale-name aliases stored in older block payloads.
     *
     * @var array<string, string>
     */
    private const LEGACY_LOCALE_NAMES = [
        'sr' => 'Srpski',
        'en' => 'English',
        'it' => 'Italiano',
    ];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        private array $attributes,
        private string $locale,
        private string $defaultLocale,
        private PrefetchStore $prefetch,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function make(
        array $attributes,
        ?string $locale = null,
        ?PrefetchStore $prefetch = null,
    ): self {
        $resolvedLocale = $locale ?? app()->getLocale();
        $defaultLocale = function_exists('default_locale')
            ? default_locale()
            : (string) config('locales.default', 'sr');

        return new self(
            attributes: $attributes,
            locale: $resolvedLocale,
            defaultLocale: $defaultLocale,
            prefetch: $prefetch ?? new PrefetchStore,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->attributes;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function defaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function raw(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    public function string(string $key, string $default = ''): string
    {
        $val = $this->attributes[$key] ?? null;

        return is_scalar($val) && (string) $val !== '' ? (string) $val : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $val = $this->attributes[$key] ?? null;

        return is_numeric($val) ? (int) $val : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        if (! array_key_exists($key, $this->attributes) || $this->attributes[$key] === null) {
            return $default;
        }

        return (bool) $this->attributes[$key];
    }

    /**
     * @param  array<int|string, mixed>  $default
     * @return array<int|string, mixed>
     */
    public function array(string $key, array $default = []): array
    {
        $val = $this->attributes[$key] ?? null;

        return is_array($val) ? $val : $default;
    }

    /**
     * Resolve a localized string from the block payload with consistent fallback order.
     *
     * @param  array<int, string>  $fallbackKeys
     */
    public function trans(string $key, string $default = '', array $fallbackKeys = []): string
    {
        foreach ([$key, ...$fallbackKeys] as $candidateKey) {
            if (! array_key_exists($candidateKey, $this->attributes)) {
                continue;
            }

            $resolved = $this->resolveLocalizedValue($this->attributes[$candidateKey]);
            if ($resolved !== null && $resolved !== '') {
                return $resolved;
            }
        }

        return $default;
    }

    /**
     * Resolve a localized string from a nested repeater item array.
     *
     * @param  array<string, mixed>  $item
     * @param  array<int, string>  $fallbackKeys
     */
    public function transFrom(array $item, string $key, string $default = '', array $fallbackKeys = []): string
    {
        foreach ([$key, ...$fallbackKeys] as $candidateKey) {
            if (! array_key_exists($candidateKey, $item)) {
                continue;
            }

            $resolved = $this->resolveLocalizedValue($item[$candidateKey]);
            if ($resolved !== null && $resolved !== '') {
                return $resolved;
            }
        }

        return $default;
    }

    /**
     * Resolve a delimited string (or array) into trimmed non-empty lines/tokens.
     *
     * @return array<int, string>
     */
    public function lines(string $key, string $separator = "\n"): array
    {
        return $this->splitLines($this->attributes[$key] ?? null, $separator);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<int, string>
     */
    public function linesFrom(array $item, string $key, string $separator = "\n"): array
    {
        return $this->splitLines($item[$key] ?? null, $separator);
    }

    /**
     * Sanitize a URL field via safe_url(), supporting fallback keys.
     *
     * @param  array<int, string>  $fallbackKeys
     */
    public function url(
        string $key,
        string $fallback = '#',
        bool $allowMailtoTel = true,
        array $fallbackKeys = [],
    ): string {
        foreach ([$key, ...$fallbackKeys] as $candidateKey) {
            $raw = $this->attributes[$candidateKey] ?? null;
            if (is_string($raw) && trim($raw) !== '') {
                return safe_url($raw, allowMailtoTel: $allowMailtoTel, fallback: $fallback);
            }
        }

        return $fallback;
    }

    /**
     * Resolve a single Curator media ID or direct URL into a sanitized ResolvedMedia DTO.
     */
    public function media(string $key, string $defaultAlt = '', bool $allowStorageFallback = false): ?ResolvedMedia
    {
        $candidate = $this->attributes[$key] ?? null;

        if (is_array($candidate)) {
            $candidate = $candidate[0] ?? null;
        }

        return $this->resolveMediaEntry($candidate, $defaultAlt, $allowStorageFallback);
    }

    /**
     * Resolve an array of Curator media IDs, URLs, or media arrays into ResolvedMedia DTOs.
     *
     * @return array<int, ResolvedMedia>
     */
    public function mediaList(string $key, string $defaultAlt = 'Image', bool $allowStorageFallback = false): array
    {
        $entries = $this->attributes[$key] ?? null;
        if (! is_array($entries) || $entries === []) {
            return [];
        }

        $bag = new PrefetchBag;
        $bag->addMediaIds($entries);
        $this->prefetch->loadMedia($bag->mediaIds());

        $resolved = [];
        foreach ($entries as $entry) {
            $media = $this->resolveMediaEntry($entry, $defaultAlt, $allowStorageFallback);
            if ($media !== null) {
                $resolved[] = $media;
            }
        }

        return $resolved;
    }

    /**
     * @param  array<string, string>  $defaults
     */
    public function style(array $defaults = []): BlockStyle
    {
        $rawStyle = is_array($this->attributes['style'] ?? null) ? $this->attributes['style'] : [];

        return BlockStyle::fromArray($rawStyle, $defaults);
    }

    public function prefetch(): PrefetchStore
    {
        return $this->prefetch;
    }

    private function resolveLocalizedValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            $candidates = array_values(array_unique(array_filter([
                $this->locale,
                self::LEGACY_LOCALE_NAMES[$this->locale] ?? null,
                $this->defaultLocale,
                self::LEGACY_LOCALE_NAMES[$this->defaultLocale] ?? null,
                'sr',
                'Srpski',
                'en',
                'English',
                'it',
                'Italiano',
            ])));

            foreach ($candidates as $candidate) {
                if (isset($value[$candidate]) && is_scalar($value[$candidate]) && (string) $value[$candidate] !== '') {
                    return (string) $value[$candidate];
                }
            }

            foreach ($value as $fallbackItem) {
                if (is_scalar($fallbackItem) && (string) $fallbackItem !== '') {
                    return (string) $fallbackItem;
                }
            }

            return null;
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * @return array<int, string>
     */
    private function splitLines(mixed $value, string $separator): array
    {
        if (is_array($value)) {
            // Could be a localized map (e.g. ['sr' => "a\nb", 'en' => "c\nd"]) or a plain list
            $localized = $this->resolveLocalizedValue($value);
            if (! array_is_list($value) && $localized !== null) {
                $value = $localized;
            } else {
                return array_values(array_filter(array_map(
                    fn ($v) => is_scalar($v) ? trim((string) $v) : '',
                    $value
                ), fn (string $v) => $v !== ''));
            }
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode($separator, $value)),
            fn (string $line) => $line !== ''
        ));
    }

    private function resolveMediaEntry(mixed $entry, string $defaultAlt, bool $allowStorageFallback): ?ResolvedMedia
    {
        if ($entry === null || $entry === '') {
            return null;
        }

        if (is_array($entry) && isset($entry['url']) && is_string($entry['url'])) {
            $safeUrl = safe_url($entry['url'], allowMailtoTel: false, fallback: '');
            if ($safeUrl === '') {
                return null;
            }

            return new ResolvedMedia(
                url: $safeUrl,
                alt: (string) ($entry['alt'] ?? $defaultAlt),
                caption: (string) ($entry['caption'] ?? ''),
            );
        }

        if (! is_string($entry) && ! is_int($entry)) {
            return null;
        }

        $bag = new PrefetchBag;
        if ($bag->isMediaLookupId($entry)) {
            $record = $this->prefetch->media($entry);
            if ($record !== null) {
                $rawUrl = (string) ($record->url ?? $record->signedUrl ?? '');
                $safeUrl = safe_url($rawUrl, allowMailtoTel: false, fallback: '');
                if ($safeUrl !== '') {
                    return new ResolvedMedia(
                        url: $safeUrl,
                        alt: (string) ($record->alt ?? $record->title ?? $defaultAlt),
                        caption: (string) ($record->caption ?? ''),
                    );
                }
            }
        }

        if (is_string($entry)) {
            if (str_starts_with($entry, 'http://') || str_starts_with($entry, 'https://') || str_starts_with($entry, '/')) {
                $safeUrl = safe_url($entry, allowMailtoTel: false, fallback: '');

                return $safeUrl !== '' ? new ResolvedMedia(url: $safeUrl, alt: $defaultAlt) : null;
            }

            if ($allowStorageFallback && str_contains($entry, '/')) {
                $safeUrl = safe_url(Storage::url($entry), allowMailtoTel: false, fallback: '');

                return $safeUrl !== '' ? new ResolvedMedia(url: $safeUrl, alt: $defaultAlt) : null;
            }
        }

        return null;
    }
}
