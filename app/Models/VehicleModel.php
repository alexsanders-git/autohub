<?php

namespace App\Models;

use Database\Factories\VehicleModelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Vehicle model (e.g. Toyota Camry). Named VehicleModel to avoid a clash with Eloquent's Model.
 * The slug is unique within its brand and vehicle type.
 */
#[Fillable(['brand_id', 'vehicle_type_id', 'name', 'slug'])]
class VehicleModel extends Model
{
    /** @use HasFactory<VehicleModelFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (VehicleModel $model) {
            $model->slug = $model->slug ?: Str::slug($model->name);
        });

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
}
