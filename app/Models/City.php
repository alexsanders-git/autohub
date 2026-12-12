<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The slug is unique within its region (two regions may have a city with the same name).
 */
#[Fillable(['region_id', 'name', 'slug'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use GeneratesSlug, HasFactory;

    protected static function booted(): void
    {
        // Cities are part of the cached regions list.
        static::saved(fn () => Region::flushApiCache());
        static::deleted(fn () => Region::flushApiCache());
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
