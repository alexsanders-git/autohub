<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A brand can produce several vehicle types (e.g. BMW cars and motorcycles);
 * the link to a vehicle type goes through its models.
 */
#[Fillable(['name', 'slug'])]
class Brand extends Model
{
    /**
     * @return HasMany<VehicleModel, $this>
     */
    public function vehicleModels(): HasMany
    {
        return $this->hasMany(VehicleModel::class);
    }
}
