<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Slugger
{
    /**
     * Create a unique, URL safe slug for the given model class.
     *
     * @param  class-string<Model>  $model
     */
    public static function make(
        string $value,
        string $model,
        ?int $ignoreId = null,
        string $column = 'slug',
        int $maxLength = 240,
    ): string {
        $safeMax = max(16, $maxLength);
        $base = Str::limit(Str::slug($value), $safeMax, '');
        $base = rtrim($base, '-');

        if ($base === '') {
            $base = 'item-'.Str::lower(Str::random(8));
        }

        $slug = $base;
        $counter = 2;

        while (
            $model::query()
                ->where($column, $slug)
                ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $suffix = '-'.$counter++;
            $trimmedBase = rtrim(Str::limit($base, max(8, $safeMax - strlen($suffix)), ''), '-');
            $slug = $trimmedBase.$suffix;
        }

        return $slug;
    }
}
