<?php

namespace App\Models;

use App\Support\SiteData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'translations',
        'color',
        'sort_order',
        'is_active',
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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * All descendant ids, including this category (resolved in-memory from cached parent map).
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $childrenByParent = Cache::remember('site.categories.parents', SiteData::CACHE_TTL_SECONDS, function (): array {
            $map = [];
            foreach (static::query()->get(['id', 'parent_id']) as $cat) {
                $parentId = (int) ($cat->parent_id ?? 0);
                $map[$parentId][] = (int) $cat->id;
            }

            return $map;
        });

        $ids = [(int) $this->id];
        $queue = [(int) $this->id];

        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($childrenByParent[$current] ?? [] as $childId) {
                $ids[] = $childId;
                $queue[] = $childId;
            }
        }

        return $ids;
    }

    /**
     * Flattened list of categories for select inputs.
     *
     * @return array<int, array{id: int, name: string, depth: int}>
     */
    public static function treeOptions(): array
    {
        $all = static::query()
            ->ordered()
            ->get(['id', 'name', 'parent_id']);

        $byParent = $all->groupBy(fn (Category $category) => $category->parent_id ?? 0);

        $flatten = function (int $parentId, int $depth = 0) use (&$flatten, $byParent): array {
            return $byParent->get($parentId, collect())
                ->flatMap(function (Category $category) use ($flatten, $depth): array {
                    return [
                        ['id' => $category->id, 'name' => $category->name, 'depth' => $depth],
                        ...$flatten($category->id, $depth + 1),
                    ];
                })
                ->values()
                ->all();
        };

        return $flatten(0);
    }
}
