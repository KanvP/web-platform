<?php

namespace App\Models;

use App\Support\SiteData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Widget extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'content',
        'translations',
        'location',
        'sort_order',
        'is_active',
        'settings',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => SiteData::flushCache());
        static::deleted(fn () => SiteData::flushCache());
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'settings' => 'array',
            'translations' => 'array',
        ];
    }

    public function translated(string $field, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        if ($locale !== 'lo') {
            $value = data_get($this->translations, "{$locale}.{$field}");
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return $this->{$field};
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeLocation(Builder $query, string $location): Builder
    {
        return $query->where('location', $location);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }
}
