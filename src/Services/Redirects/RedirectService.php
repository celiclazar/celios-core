<?php

namespace Celios\Core\Services\Redirects;

use Celios\Core\Models\Redirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RedirectService
{
    protected bool $tableExists = false;

    /**
     * Validate a redirect rule (format, reserved paths, open-redirect safety, self-loop, and multi-hop cycles).
     * Returns an error message string if invalid, or null when valid.
     */
    public function validateRule(
        ?string $sourcePath,
        ?string $targetUrl,
        int $statusCode = Redirect::STATUS_PERMANENT,
        ?int $ignoreId = null,
    ): ?string {
        if (! in_array($statusCode, Redirect::ALLOWED_STATUS_CODES, true)) {
            return __('redirects.error_invalid_status');
        }

        $normalizedSource = Redirect::normalizeSourcePath($sourcePath);
        if ($normalizedSource === '') {
            return __('redirects.error_invalid_source');
        }

        if (Redirect::isReservedSourcePath($normalizedSource)) {
            return __('redirects.error_reserved_source');
        }

        if ($statusCode === Redirect::STATUS_GONE) {
            return null;
        }

        $normalizedTarget = Redirect::normalizeTargetUrl($targetUrl, $statusCode);
        if ($normalizedTarget === null) {
            return __('redirects.error_invalid_target');
        }

        $localTargetPath = Redirect::extractLocalPathFromTarget($normalizedTarget);
        if ($localTargetPath === null) {
            return null;
        }

        if ($localTargetPath === $normalizedSource) {
            return __('redirects.error_self_redirect');
        }

        if ($this->wouldCreateCycle($normalizedSource, $localTargetPath, $ignoreId)) {
            return __('redirects.error_redirect_loop');
        }

        return null;
    }

    /**
     * Check whether adding/updating `sourcePath -> targetLocalPath` would create a redirect cycle (A -> B -> ... -> A).
     */
    public function wouldCreateCycle(string $sourcePath, string $targetLocalPath, ?int $ignoreId = null, int $maxHops = 15): bool
    {
        $source = Redirect::normalizeSourcePath($sourcePath);
        $cursor = Redirect::normalizeSourcePath($targetLocalPath);

        if ($source === '' || $cursor === '') {
            return false;
        }

        if ($cursor === $source) {
            return true;
        }

        try {
            if (! Schema::hasTable((new Redirect)->getTable())) {
                return false;
            }
        } catch (\Throwable) {
            return false;
        }

        $visited = [$source => true];
        $hops = 0;

        while ($cursor !== '' && $hops < $maxHops) {
            if (isset($visited[$cursor])) {
                return true;
            }
            $visited[$cursor] = true;

            $query = Redirect::query()
                ->where('source_path', $cursor)
                ->where('is_active', true)
                ->where('status_code', '!=', Redirect::STATUS_GONE);

            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }

            $nextTarget = $query->value('target_url');
            if (! is_string($nextTarget) || $nextTarget === '') {
                return false;
            }

            $nextLocal = Redirect::extractLocalPathFromTarget($nextTarget);
            if ($nextLocal === null) {
                return false;
            }

            $cursor = $nextLocal;
            $hops++;
        }

        return false;
    }

    /**
     * Automatically create/update 301 redirects when localized model URLs change.
     * Cleans up reverse redirects (when reverting a slug) and collapses chained auto-redirects.
     *
     * @param  array<string, string>  $oldPaths  Map of locale => old path
     * @param  array<string, string>  $newPaths  Map of locale => new path
     */
    public function recordSlugRedirects(array $oldPaths, array $newPaths): void
    {
        if (! $this->redirectsTableExists()) {
            return;
        }

        foreach ($oldPaths as $locale => $rawOldPath) {
            $rawNewPath = $newPaths[$locale] ?? null;
            if (! is_string($rawNewPath) || trim($rawNewPath) === '') {
                continue;
            }

            $oldPath = Redirect::normalizeSourcePath($rawOldPath);
            $newPath = Redirect::normalizeSourcePath($rawNewPath);

            if (
                $oldPath === ''
                || $newPath === ''
                || $oldPath === $newPath
                || Redirect::isReservedSourcePath($oldPath)
            ) {
                continue;
            }

            try {
                // 1. If a redirect currently exists FROM the new path (e.g. slug reverted back), remove it to avoid loops.
                Redirect::query()
                    ->where('source_path', $newPath)
                    ->get()
                    ->each
                    ->delete();

                // 2. Collapse any existing automatic redirects pointing to $oldPath so they jump directly to $newPath.
                $chained = Redirect::query()
                    ->where('is_automatic', true)
                    ->where('target_url', $oldPath)
                    ->get();

                foreach ($chained as $chain) {
                    if ($chain->source_path === $newPath) {
                        $chain->delete();
                    } else {
                        $chain->update(['target_url' => $newPath]);
                    }
                }

                // 3. Create or update the automatic 301 redirect if it does not introduce a cycle.
                $existing = Redirect::query()->where('source_path', $oldPath)->first();
                if ($this->wouldCreateCycle($oldPath, $newPath, $existing?->id)) {
                    continue;
                }

                Redirect::query()->updateOrCreate(
                    ['source_path' => $oldPath],
                    [
                        'target_url' => $newPath,
                        'status_code' => Redirect::STATUS_PERMANENT,
                        'is_active' => true,
                        'is_automatic' => true,
                    ]
                );
            } catch (\Throwable) {
                // Never fail content saving if auto-redirect bookkeeping hits an unexpected edge case
            }
        }
    }

    /**
     * Remove automatic redirects whose source path is now served by live content
     * (e.g. a new page re-using a previously renamed slug). Manual rules are kept,
     * since an editor may intentionally override a live URL.
     *
     * @param  array<int, string>  $livePaths
     */
    public function clearShadowingRedirects(array $livePaths): void
    {
        $sources = [];
        foreach ($livePaths as $path) {
            $normalized = Redirect::normalizeSourcePath(is_string($path) ? $path : null);
            if ($normalized !== '' && ! Redirect::isReservedSourcePath($normalized)) {
                $sources[$normalized] = true;
            }
        }

        if ($sources === [] || ! $this->redirectsTableExists()) {
            return;
        }

        try {
            Redirect::query()
                ->where('is_automatic', true)
                ->whereIn('source_path', array_keys($sources))
                ->get()
                ->each
                ->delete();
        } catch (\Throwable) {
            // Never fail content saving because of redirect bookkeeping
        }
    }

    /**
     * Memoized positive check for the redirects table (avoids a schema query on every content save).
     */
    protected function redirectsTableExists(): bool
    {
        if ($this->tableExists) {
            return true;
        }

        try {
            return $this->tableExists = Schema::hasTable((new Redirect)->getTable());
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Increment hit counter and last_hit_at atomically without triggering Eloquent cache invalidation.
     */
    public function recordHit(int $redirectId): void
    {
        if ($redirectId <= 0) {
            return;
        }

        try {
            Redirect::query()
                ->whereKey($redirectId)
                ->update([
                    'hits_count' => DB::raw('hits_count + 1'),
                    'last_hit_at' => now(),
                ]);
        } catch (\Throwable) {
            // Never block or break a redirect response if hit tracking fails
        }
    }

    /**
     * Import redirect rules from CSV text (`source_path,target_url,status_code`).
     *
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFromCsv(string $csvContent, bool $overwriteExisting = false): array
    {
        // Strip UTF-8 BOM if present
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $lines = preg_split('/\r\n|\r|\n/', $clean) ?: [];

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $delimiter = $this->detectCsvDelimiter($lines);
        $rowNumber = 0;

        foreach ($lines as $rawLine) {
            $rowNumber++;
            if (trim($rawLine) === '') {
                continue;
            }

            $columns = str_getcsv($rawLine, $delimiter, '"', '\\');
            $sourceRaw = trim((string) ($columns[0] ?? ''));
            $targetRaw = trim((string) ($columns[1] ?? ''));
            $statusRaw = trim((string) ($columns[2] ?? ''));

            // Skip header row if detected
            if (
                $rowNumber === 1
                && in_array(strtolower($sourceRaw), ['source', 'source_path', 'from', 'old_url', 'old_path'], true)
            ) {
                continue;
            }

            $statusCode = $statusRaw !== '' ? (int) $statusRaw : Redirect::STATUS_PERMANENT;
            $sourceNormalized = Redirect::normalizeSourcePath($sourceRaw);

            $existing = $sourceNormalized !== ''
                ? Redirect::query()->where('source_path', $sourceNormalized)->first()
                : null;

            if ($existing !== null && ! $overwriteExisting) {
                $skipped++;

                continue;
            }

            $validationError = $this->validateRule(
                sourcePath: $sourceRaw,
                targetUrl: $statusCode === Redirect::STATUS_GONE ? null : $targetRaw,
                statusCode: $statusCode,
                ignoreId: $existing?->id,
            );

            if ($validationError !== null) {
                $skipped++;
                $errors[] = "Row {$rowNumber} ({$sourceRaw}): {$validationError}";

                continue;
            }

            $payload = [
                'source_path' => $sourceNormalized,
                'target_url' => $statusCode === Redirect::STATUS_GONE
                    ? null
                    : Redirect::normalizeTargetUrl($targetRaw, $statusCode),
                'status_code' => $statusCode,
                'is_active' => true,
                'is_automatic' => false,
            ];

            if ($existing !== null) {
                $existing->update($payload);
                $updated++;
            } else {
                Redirect::create($payload);
                $created++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<int, string>  $lines
     */
    protected function detectCsvDelimiter(array $lines): string
    {
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
        }

        return ',';
    }
}
