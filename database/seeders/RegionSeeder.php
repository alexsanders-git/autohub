<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Regions (states) and cities from database/seeders/data/regions.php.
 * Safe to run repeatedly: rows are matched by slug, nothing is duplicated,
 * and records changed in the admin panel (names, order) are left as they are.
 */
class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/regions.php');

        foreach ($data as $regionName => $cities) {
            // The model puts new regions at the end of the list.
            $region = Region::firstOrCreate(['slug' => Str::slug($regionName)], ['name' => $regionName]);

            foreach ($cities as $cityName) {
                City::firstOrCreate(
                    ['region_id' => $region->id, 'slug' => Str::slug($cityName)],
                    ['name' => $cityName],
                );
            }
        }
    }
}
