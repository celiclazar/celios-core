<?php

namespace Celios\Core\Http\Resources\V1;

use Celios\Core\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Redirect
 */
class RedirectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source_path' => $this->source_path,
            'target_url' => $this->target_url,
            'status_code' => (int) $this->status_code,
            'is_active' => (bool) $this->is_active,
            'is_automatic' => (bool) $this->is_automatic,
            'hits_count' => (int) $this->hits_count,
            'last_hit_at' => $this->last_hit_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
