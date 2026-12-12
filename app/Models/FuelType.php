<?php

namespace App\Models;

use App\Models\Concerns\FlushesApiCache;
use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\FuelTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Petrol, diesel, electric, ...
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class FuelType extends Model
{
    /** @use HasFactory<FuelTypeFactory> */
    use FlushesApiCache, GeneratesSlug, HasFactory, HasSortOrder;

    /**
     * Part of GET /api/v1/specifications.
     */
    public static function apiCacheGroup(): string
    {
        return 'specifications';
    }
}
