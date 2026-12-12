<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\BodyTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Body type of a vehicle type (sedan for cars, cruiser for motorcycles).
 * Slug and display order are kept per vehicle type.
 */
#[Fillable(['vehicle_type_id', 'name', 'slug', 'sort_order'])]
class BodyType extends Model
{
    /** @use HasFactory<BodyTypeFactory> */
    use GeneratesSlug, HasFactory, HasSortOrder;

    protected string $sortOrderGroup = 'vehicle_type_id';

    /**
     * @return BelongsTo<VehicleType, $this>
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }
}
