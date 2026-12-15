<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PostAttachment extends Model
{
    protected $fillable = [
        'post_id',
        'media_id',
        'name',
        'file_name',
        'path',
        'mime_type',
        'size',
    ];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function getUrlAttribute(): string
    {
        if ($this->media_id && $this->relationLoaded('media') && $this->media) {
            return $this->media->url;
        }

        if ($this->path) {
            return Storage::disk('public')->url($this->path);
        }

        return $this->media?->url ?? '';
    }
}
