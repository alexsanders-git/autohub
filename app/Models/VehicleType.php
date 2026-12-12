<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletionWhenInUse;
use App\Support\DictionaryCache;
use Database\Factories\VehicleTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Car, truck, motorcycle. Ordered manually by sort_order (drag and drop in the admin panel).
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class VehicleType extends Model
{
    /** @use HasFactory<VehicleTypeFactory> */
    use HasFactory, PreventsDeletionWhenInUse;

    protected static function booted(): void
    {
        static::creating(function (VehicleType $type) {
            $type->slug = $type->slug ?: Str::slug($type->name);

            // New types go to the end of the list.
            if (! $type->sort_order) {
                $type->sort_order = (int) static::max('sort_order') + 1;
            }
        });

        static::saved(fn () => static::flushApiCache());
        static::deleted(fn () => static::flushApiCache());
    }

    /**
     * Cache group of the public vehicle dictionaries (types, brands, models).
     */
    public const API_CACHE_GROUP = 'vehicles';

    /**
     * Must be called after any change of vehicle types, brands or models, including bulk
     * query updates that skip model events (e.g. drag-and-drop reordering in the admin panel).
     */
    public static function flushApiCache(): void
    {
        DictionaryCache::flush(self::API_CACHE_GROUP);
    }

    /**
     * @return HasMany<VehicleModel, $this>
     */
    public function models(): HasMany
    {
        return $this->hasMany(VehicleModel::class);
    }

    protected function deletionBlockers(): array
    {
        return [
            'models' => 'This vehicle type still has models. Delete or move them first.',
        ];
    }
}
