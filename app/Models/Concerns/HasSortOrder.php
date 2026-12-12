<?php

namespace App\Models\Concerns;

/**
 * Manual display order in the "sort_order" column (drag and drop in the admin panel).
 *
 * New records without an explicit order go to the end of the list. Models whose order
 * is kept per parent (e.g. body types per vehicle type) set $sortOrderGroup to the
 * parent's foreign key column.
 */
trait HasSortOrder
{
    public static function bootHasSortOrder(): void
    {
        static::creating(function (self $model) {
            if ($model->sort_order) {
                return;
            }

            $group = $model->sortOrderGroup ?? null;

            $model->sort_order = (int) static::query()
                ->when($group, fn ($query) => $query->where($group, $model->{$group}))
                ->max('sort_order') + 1;
        });
    }
}
