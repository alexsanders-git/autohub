<?php

namespace App\Models\Concerns;

use App\Support\DictionaryCache;

/**
 * Invalidates the cached public API lists of the model's dictionary group
 * whenever a record is saved or deleted. Bulk query updates skip model events,
 * so callers like drag-and-drop reordering call flushApiCache() themselves
 * (see App\Filament\Support\FlushesApiCacheOnReorder).
 *
 * Models using this trait implement apiCacheGroup().
 */
trait FlushesApiCache
{
    abstract public static function apiCacheGroup(): string;

    public static function bootFlushesApiCache(): void
    {
        static::saved(fn () => static::flushApiCache());
        static::deleted(fn () => static::flushApiCache());
    }

    public static function flushApiCache(): void
    {
        DictionaryCache::flush(static::apiCacheGroup());
    }
}
