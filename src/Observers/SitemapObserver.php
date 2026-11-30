<?php

namespace Celios\Core\Observers;

use Celios\Core\Models\Setting;
use Celios\Core\Services\Sitemap\SitemapGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SitemapObserver
{
    /**
     * Setting keys that actually affect sitemap URLs.
     *
     * @var array<int, string>
     */
    protected const RELEVANT_SETTING_KEYS = [
        'active_modules',
    ];

    protected static bool $terminatingRegistered = false;

    /**
     * Handle model saved event.
     */
    public function saved(Model $model): void
    {
        if (! $this->shouldHandle($model)) {
            return;
        }

        $this->updateSitemap();
    }

    /**
     * Handle model deleted event.
     */
    public function deleted(Model $model): void
    {
        if (! $this->shouldHandle($model)) {
            return;
        }

        $this->updateSitemap();
    }

    /**
     * Handle model restored event.
     */
    public function restored(Model $model): void
    {
        if (! $this->shouldHandle($model)) {
            return;
        }

        $this->updateSitemap();
    }

    protected function shouldHandle(Model $model): bool
    {
        if ($model instanceof Setting) {
            return in_array((string) $model->key, self::RELEVANT_SETTING_KEYS, true);
        }

        return true;
    }

    /**
     * Invalidate cache immediately and schedule a single debounced, locked static file write on termination.
     */
    protected function updateSitemap(): void
    {
        try {
            $generator = app(SitemapGenerator::class);
            $generator->clearCache();

            if (! config('sitemap.generate_static', true)) {
                return;
            }

            if (self::$terminatingRegistered) {
                return;
            }

            self::$terminatingRegistered = true;

            app()->terminating(static function (): void {
                self::$terminatingRegistered = false;

                try {
                    $lock = Cache::lock('celios_sitemap_static_write', 15);
                    if (! $lock->get()) {
                        return;
                    }

                    try {
                        app(SitemapGenerator::class)->writeToFile();
                    } finally {
                        $lock->release();
                    }
                } catch (\Throwable $e) {
                    Log::warning('Failed to automatically regenerate static sitemap: '.$e->getMessage());
                }
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to automatically invalidate sitemap: '.$e->getMessage());
        }
    }
}
