<?php

namespace App\Models;

use App\Support\SafeUrl;
use App\Support\SiteData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'user_id',
        'name',
        'file_name',
        'path',
        'mime_type',
        'size',
        'alt_text',
    ];

    protected $appends = ['url'];

    protected static function booted(): void
    {
        static::saved(fn () => SiteData::flushCache());
        static::deleted(fn () => SiteData::flushCache());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'cover_media_id');
    }

    /**
     * @return HasMany<PostImage, $this>
     */
    public function postImages(): HasMany
    {
        return $this->hasMany(PostImage::class);
    }

    /**
     * @return HasMany<PostAttachment, $this>
     */
    public function postAttachments(): HasMany
    {
        return $this->hasMany(PostAttachment::class);
    }

    public function getUrlAttribute(): string
    {
        return $this->path ? Storage::disk('public')->url($this->path) : '';
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    /**
     * Store an uploaded file on the public disk and create a sanitized Media record.
     */
    public static function storeUploaded(
        UploadedFile $file,
        ?int $userId = null,
        ?string $altText = null,
        string $directory = 'media',
        string $fallbackName = 'media',
    ): self {
        $path = $file->store($directory, 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Failed to store uploaded file.');
        }

        $originalName = SafeUrl::sanitizeFileName($file->getClientOriginalName(), $fallbackName);
        $baseName = Str::limit(pathinfo($originalName, PATHINFO_FILENAME) ?: $fallbackName, 255, '');

        return static::query()->create([
            'user_id' => $userId,
            'name' => $baseName,
            'file_name' => $originalName,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
            'alt_text' => $altText,
        ]);
    }
}
