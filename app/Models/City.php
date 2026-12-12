<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The slug is unique within its region (two regions may have a city with the same name).
 */
#[Fillable(['region_id', 'name', 'slug'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use GeneratesSlug, HasFactory, PreventsDeletionWhenInUse;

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

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    protected function deletionBlockers(): array
    {
        return [
            'posts' => 'This city is used by posts.',
        ];
    }
}
