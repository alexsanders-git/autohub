<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Regions (states) and cities. Safe to run repeatedly: rows are matched by slug.
 */
class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/regions.php');

        $sort = 0;
        foreach ($data as $regionName => $cities) {
            $region = Region::updateOrCreate(
                ['slug' => Str::slug($regionName)],
                ['name' => $regionName, 'sort_order' => ++$sort],
            );

            foreach ($cities as $cityName) {
                City::updateOrCreate(
                    ['region_id' => $region->id, 'slug' => Str::slug($cityName)],
                    ['name' => $cityName],
                );
            }
        }
    }
}
