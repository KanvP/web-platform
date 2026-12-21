<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\SiteData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property array<string, mixed>|null $translations
 * @property string|null $color
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Category extends Model
{
    use HasTranslations;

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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'translations' => 'array',
        ];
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
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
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
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * All descendant ids, including this category (resolved in-memory from cached category map).
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        return SiteData::categoryDescendantIds((int) $this->id);
    }

    /**
     * Flattened list of categories for select inputs.
     *
     * @return array<int, array{id: int, name: string, depth: int}>
     */
    public static function treeOptions(): array
    {
        /** @var array<int, array{id: int, name: string, depth: int}> $options */
        $options = Cache::remember('site.categories.tree_options', SiteData::CACHE_TTL_SECONDS, function (): array {
            $all = static::query()
                ->ordered()
                ->get(['id', 'name', 'parent_id']);

            $byParent = $all->groupBy(fn (Category $category) => $category->parent_id ?? 0);
            $visited = [];

            $flatten = function (int $parentId, int $depth = 0) use (&$flatten, &$visited, $byParent): array {
                return $byParent->get($parentId, collect())
                    ->flatMap(function (Category $category) use (&$visited, $flatten, $depth): array {
                        if (isset($visited[$category->id])) {
                            return [];
                        }
                        $visited[$category->id] = true;

                        return [
                            ['id' => (int) $category->id, 'name' => (string) $category->name, 'depth' => $depth],
                            ...$flatten((int) $category->id, $depth + 1),
                        ];
                    })
                    ->values()
                    ->all();
            };

            return $flatten(0);
        });

        return $options;
    }
}
