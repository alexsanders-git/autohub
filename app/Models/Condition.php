<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Technical condition of the vehicle (undamaged, damaged, not running, ...).
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class Condition extends Model {}
