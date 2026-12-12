<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\ConditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Technical condition of the vehicle: undamaged, repaired, damaged, ...
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class Condition extends Model
{
    /** @use HasFactory<ConditionFactory> */
    use GeneratesSlug, HasFactory, HasSortOrder;
}
