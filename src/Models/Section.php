<?php

namespace Celios\Core\Models;

use Celios\Core\Rendering\Support\SectionStyle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Section extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sections';

    protected $fillable = [
        'name',
        'slug',
        'category',
        'layout',
        'style',
        'header',
        'columns',
        'is_active',
    ];

    protected $casts = [
        'style' => 'array',
        'header' => 'array',
        'columns' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            Page::incrementCacheVersion();
        });

        static::deleted(function () {
            Page::incrementCacheVersion();
        });

        static::restored(function () {
            Page::incrementCacheVersion();
        });
    }

    public function getGridClasses(): string
    {
        return SectionStyle::gridClassesFor((string) ($this->layout ?? '1_col'));
    }

    public function getColumnSpanClass(int $colIndex): string
    {
        return SectionStyle::columnSpanClassFor((string) ($this->layout ?? '1_col'), $colIndex);
    }

    public function getBackgroundClasses(): string
    {
        return SectionStyle::backgroundClassesFor((string) ($this->style['background'] ?? 'default'));
    }

    public function getPaddingClasses(): string
    {
        return SectionStyle::paddingClassesFor((string) ($this->style['padding_y'] ?? 'md'));
    }

    public function getMaxWidthClasses(): string
    {
        return SectionStyle::maxWidthClassesFor((string) ($this->style['max_width'] ?? 'default'));
    }

    public function getGapClasses(): string
    {
        return SectionStyle::gapClassesFor((string) ($this->style['gap'] ?? 'md'));
    }

    public function getItemsAlignClasses(): string
    {
        return SectionStyle::itemsAlignClassesFor((string) ($this->style['items_align'] ?? 'top'));
    }

    /**
     * Resolves localized header value.
     */
    public function getHeaderField(string $field): ?string
    {
        $header = $this->header ?? [];
        $val = $header[$field] ?? null;

        if (empty($val)) {
            return null;
        }

        if (is_array($val)) {
            $locale = app()->getLocale();

            return $val[$locale] ?? $val['sr'] ?? $val['en'] ?? $val['it'] ?? null;
        }

        return is_string($val) ? $val : null;
    }
}
