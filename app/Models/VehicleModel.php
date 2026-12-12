<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\VehicleModelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vehicle model (e.g. Toyota Camry). Named VehicleModel to avoid a clash with Eloquent's Model.
 * The slug is unique within its brand and vehicle type.
 */
#[Fillable(['brand_id', 'vehicle_type_id', 'name', 'slug'])]
class VehicleModel extends Model
{
    /** @use HasFactory<VehicleModelFactory> */
    use GeneratesSlug, HasFactory, PreventsDeletionWhenInUse;

    protected static function booted(): void
    {
        // Models also define which brands are listed for a vehicle type.
        static::saved(fn () => VehicleType::flushApiCache());
        static::deleted(fn () => VehicleType::flushApiCache());
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<VehicleType, $this>
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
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
            'posts' => 'This model is used by posts.',
        ];
    }
}
