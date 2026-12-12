<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
