<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for public dictionary endpoints (vehicle types, brands, models, ...).
 *
 * Each group (e.g. "vehicles") has a version number that is part of every cache key.
 * flush() bumps the version, so all cached lists of the group become stale at once,
 * even lists with many key variants (per brand, per filter). Old entries expire by TTL.
 *
 * Only plain attribute arrays are stored: the cache does not unserialize PHP objects
 * ('serializable_classes' => false in config/cache.php), so models are rebuilt on read.
 */
class DictionaryCache
{
    private const TTL_SECONDS = 86400;

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  Closure(): iterable<TModel>  $query
     * @return Collection<int, TModel>
     */
    public static function models(string $group, string $key, string $modelClass, Closure $query): Collection
    {
        $rows = Cache::remember(
            self::key($group, $key),
            self::TTL_SECONDS,
            fn () => collect($query())->map(fn (Model $model) => $model->getAttributes())->values()->all(),
        );

        return $modelClass::hydrate($rows);
    }

    public static function flush(string $group): void
    {
        Cache::forever(self::versionKey($group), self::version($group) + 1);
    }

    private static function key(string $group, string $key): string
    {
        return 'api.v1.'.$group.'.v'.self::version($group).'.'.$key;
    }

    private static function version(string $group): int
    {
        return (int) Cache::get(self::versionKey($group), 1);
    }

    private static function versionKey(string $group): string
    {
        return 'api.v1.'.$group.'.version';
    }
}
