<?php

namespace App\Models;

use App\Models\Concerns\FlushesApiCache;
use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\HasSortOrder;
use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\BodyTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Body type of a vehicle type (sedan for cars, cruiser for motorcycles).
 * Slug and display order are kept per vehicle type.
 */
#[Fillable(['vehicle_type_id', 'name', 'slug', 'sort_order'])]
class BodyType extends Model
{
    /** @use HasFactory<BodyTypeFactory> */
    use FlushesApiCache, GeneratesSlug, HasFactory, HasSortOrder, PreventsDeletionWhenInUse;

    protected string $sortOrderGroup = 'vehicle_type_id';

    /**
     * @return BelongsTo<VehicleType, $this>
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    /**
     * Body types are part of the public vehicle dictionaries.
     */
    public static function apiCacheGroup(): string
    {
        return VehicleType::API_CACHE_GROUP;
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
            'posts' => 'This body type is used by posts.',
        ];
    }
}
