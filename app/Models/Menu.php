<?php

namespace App\Models;

use App\Support\SiteData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = [
        'parent_id',
        'title',
        'translations',
        'type',
        'url',
        'target_id',
        'location',
        'sort_order',
        'is_active',
    ];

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
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'target_id' => 'integer',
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

        $fallback = $this->getAttribute($field);

        return is_string($fallback) ? $fallback : null;
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLocation(Builder $query, string $location): Builder
    {
        return $query->where('location', $location);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }

    /**
     * All descendant ids, including this menu item (resolved in a single query with cycle protection).
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $childrenByParent = [];
        foreach (static::query()->get(['id', 'parent_id']) as $menu) {
            $parentId = (int) ($menu->parent_id ?? 0);
            $childrenByParent[$parentId][] = (int) $menu->id;
        }

        $startId = (int) $this->id;
        $ids = [$startId];
        $visited = [$startId => true];
        $queue = [$startId];

        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($childrenByParent[$current] ?? [] as $childId) {
                if (isset($visited[$childId])) {
                    continue;
                }
                $visited[$childId] = true;
                $ids[] = $childId;
                $queue[] = $childId;
            }
        }

        return $ids;
    }
}
