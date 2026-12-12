<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\PreventsDeletionWhenInUse;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vehicle brand (make), shared by all vehicle types. Listed alphabetically.
 */
#[Fillable(['name', 'slug'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use GeneratesSlug, HasFactory, PreventsDeletionWhenInUse;

    protected static function booted(): void
    {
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
            'posts' => 'This brand is used by posts.',
            'models' => 'This brand still has models. Delete them first.',
        ];
    }
}
