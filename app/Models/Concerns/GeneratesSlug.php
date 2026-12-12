<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills an empty "slug" from "name" when the record is created.
 * Uniqueness is validated by the forms (globally or within a parent record).
 */
trait GeneratesSlug
{
    public static function bootGeneratesSlug(): void
    {
        static::creating(function (self $model) {
            $model->slug = $model->slug ?: Str::slug($model->name);
        });
    }
}
