<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * State / province. Ordered manually by sort_order (drag and drop in the admin panel).
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory, PreventsDeletionWhenInUse;

    protected static function booted(): void
    {
        static::creating(function (Region $region) {
            $region->slug = $region->slug ?: Str::slug($region->name);

            // New regions go to the end of the list.
            if (! $region->sort_order) {
                $region->sort_order = (int) static::max('sort_order') + 1;
            }
        });

        static::saved(fn () => static::flushApiCache());
        static::deleted(fn () => static::flushApiCache());
    }

    /**
     * Cache key of the public regions list (GET /api/v1/regions).
     */
    public const API_CACHE_KEY = 'api.v1.regions';

    /**
     * Must be called after any change of regions or cities, including bulk query
     * updates that skip model events (e.g. drag-and-drop reordering in the admin panel).
     */
    public static function flushApiCache(): void
    {
        Cache::forget(self::API_CACHE_KEY);
    }

    /**
     * All regions in display order, each with its cities sorted by name.
     *
     * Only plain attribute arrays are cached: the cache does not unserialize PHP objects
     * ('serializable_classes' => false in config/cache.php), so models are rebuilt on read.
     *
     * @return Collection<int, Region>
     */
    public static function withCitiesForApi(): Collection
    {
        $rows = Cache::rememberForever(self::API_CACHE_KEY, fn () => static::query()
            ->with(['cities' => fn ($query) => $query->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Region $region) => [
                'region' => $region->getAttributes(),
                'cities' => $region->cities->map(fn (City $city) => $city->getAttributes())->all(),
            ])
            ->all());

        return (new static)->newCollection(array_map(function (array $row) {
            $region = (new static)->newFromBuilder($row['region']);

            $region->setRelation('cities', (new City)->newCollection(
                array_map(fn (array $city) => (new City)->newFromBuilder($city), $row['cities']),
            ));

            return $region;
        }, $rows));
    }

    /**
     * @return HasMany<City, $this>
     */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    protected function deletionBlockers(): array
    {
        return [
            'cities' => 'This region still has cities. Delete or move them first.',
        ];
    }
}
