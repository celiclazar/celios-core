<?php

namespace Celios\Core\Http\Resources\V1;

use Celios\Core\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Page
 */
class PageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'title' => $this->getTranslation('title', $locale, false) ?: $this->title,
            'slug' => $this->getTranslation('slug', $locale, false) ?: $this->slug,
            'nested_slug' => $this->getNestedSlug($locale),
            'url' => $this->getUrl($locale),
            'type' => $this->type instanceof \BackedEnum ? $this->type->value : $this->type,
            'content' => $this->content,
            'seo' => $this->getSeoApiPayload($locale),
            'is_visible' => (bool) $this->is_visible,
            'publishing_status' => $this->publishingStatus(),
            'published_at' => $this->published_at?->toIso8601String(),
            'unpublished_at' => $this->unpublished_at?->toIso8601String(),
            'parent' => $this->whenLoaded('parent', fn () => new self($this->parent)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
