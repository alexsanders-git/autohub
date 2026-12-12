<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Vehicle brand (make), shared by all vehicle types. Listed alphabetically.
 */
#[Fillable(['name', 'slug'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory, PreventsDeletionWhenInUse;

    protected static function booted(): void
    {
        static::creating(function (Brand $brand) {
            $brand->slug = $brand->slug ?: Str::slug($brand->name);
        });

        static::saved(fn () => VehicleType::flushApiCache());
        static::deleted(fn () => VehicleType::flushApiCache());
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
            'models' => 'This brand still has models. Delete them first.',
        ];
    }
}
