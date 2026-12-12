<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Car, Truck, Motorcycle.
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class VehicleType extends Model
{
    /**
     * @return HasMany<BodyType, $this>
     */
    public function bodyTypes(): HasMany
    {
        return $this->hasMany(BodyType::class);
    }

    /**
     * @return HasMany<VehicleModel, $this>
     */
    public function vehicleModels(): HasMany
    {
        return $this->hasMany(VehicleModel::class);
    }
}
