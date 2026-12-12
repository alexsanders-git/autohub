<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Vehicle types, brands and models from database/seeders/data/vehicles.php.
 * Safe to run repeatedly: rows are matched by slug, nothing is duplicated,
 * and records changed in the admin panel (names, order) are left as they are.
 */
class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/vehicles.php');

        $types = [];
        foreach ($data['vehicle_types'] as $slug => $name) {
            // The model puts new types at the end of the list.
            $types[$slug] = VehicleType::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        foreach ($data['models'] as $typeSlug => $brands) {
            foreach ($brands as $brandName => $models) {
                $brand = Brand::firstOrCreate(['slug' => Str::slug($brandName)], ['name' => $brandName]);

                foreach ($models as $modelName) {
                    VehicleModel::firstOrCreate(
                        [
                            'brand_id' => $brand->id,
                            'vehicle_type_id' => $types[$typeSlug]->id,
                            'slug' => Str::slug($modelName),
                        ],
                        ['name' => $modelName],
                    );
                }
            }
        }
    }
}
