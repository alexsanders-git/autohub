<?php

namespace App\Models\Concerns;

use App\Support\Slug;

/**
 * Fills an empty "slug" from "name" when the record is created.
 * Uniqueness is validated by the forms (globally or within a parent record).
 */
trait GeneratesSlug
{
    public static function bootGeneratesSlug(): void
    {
        static::creating(function (self $model) {
            $model->slug = $model->slug ?: Slug::from((string) $model->name);
        });
    }
}
