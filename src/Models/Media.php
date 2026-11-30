<?php

namespace Celios\Core\Models;

use Awcodes\Curator\Models\Media as CuratorMedia;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\Storage;

class Media extends CuratorMedia
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public function url(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if (empty($this->path)) {
                    return '';
                }

                if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')) {
                    return $this->path;
                }

                $diskName = is_string($this->disk) && $this->disk !== ''
                    ? $this->disk
                    : (string) config('curator.default_disk', 'public');

                if ($diskName === 'public') {
                    return '/storage/'.ltrim($this->path, '/');
                }

                try {
                    return Storage::disk($diskName)->url($this->path);
                } catch (\Throwable) {
                    return '/storage/'.ltrim($this->path, '/');
                }
            }
        );
    }
}
