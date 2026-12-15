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
    public static function make(string $value, string $model, ?int $ignoreId = null, string $column = 'slug'): string
    {
        $base = Str::slug($value);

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
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
