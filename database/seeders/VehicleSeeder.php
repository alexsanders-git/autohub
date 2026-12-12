<?php

namespace Database\Seeders;

use App\Models\BodyType;
use App\Models\Brand;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Transmission;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Vehicle dictionaries from database/seeders/data/vehicles.php.
 * Safe to run repeatedly: rows are matched by slug, nothing is duplicated,
 * and records changed in the admin panel (names, order) are left as they are.
 * New rows get their display order from the list order (see HasSortOrder).
 */
class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/vehicles.php');

        $types = [];
        foreach ($data['vehicle_types'] as $slug => $name) {
            $types[$slug] = VehicleType::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        foreach ($data['body_types'] as $typeSlug => $names) {
            foreach ($names as $name) {
                BodyType::firstOrCreate(
                    ['vehicle_type_id' => $types[$typeSlug]->id, 'slug' => Str::slug($name)],
                    ['name' => $name],
                );
            }
        }

        $this->seedList(Transmission::class, $data['transmissions']);
        $this->seedList(FuelType::class, $data['fuel_types']);
        $this->seedList(Condition::class, $data['conditions']);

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

    /**
     * @param  class-string<Model>  $modelClass
     * @param  list<string>  $names
     */
    private function seedList(string $modelClass, array $names): void
    {
        foreach ($names as $name) {
            $modelClass::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
