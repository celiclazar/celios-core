<?php

namespace Celios\Core\Traits;

use Celios\Core\Models\CmsSlug;
use Illuminate\Database\Eloquent\Model;

trait SyncsLocalizedSlugs
{
    public static function bootSyncsLocalizedSlugs(): void
    {
        static::saved(function (Model $model): void {
            if (method_exists($model, 'getTranslations')) {
                CmsSlug::syncFor($model, $model->getTranslations('slug') ?: []);
            }
        });

        static::deleted(function (Model $model): void {
            CmsSlug::removeFor($model);
        });
    }
}
