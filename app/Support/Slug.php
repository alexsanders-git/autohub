<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The one slug rule for all dictionaries: models, seeders and admin forms.
 * Seeders match existing rows by slug, so every place must build it the same way.
 */
class Slug
{
    /**
     * Slashes separate words ("Petrol/LPG" -> "petrol-lpg") instead of being dropped.
     */
    public static function from(string $name): string
    {
        return Str::slug(str_replace('/', ' ', $name));
    }
}
