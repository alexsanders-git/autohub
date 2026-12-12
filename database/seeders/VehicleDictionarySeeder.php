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
 * Reference data for posts. Safe to run repeatedly: rows are matched by slug.
 */
class VehicleDictionarySeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/vehicles.php');

        $types = [];
        $sort = 0;
        foreach ($data['vehicle_types'] as $slug => $name) {
            $types[$slug] = VehicleType::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => ++$sort]);
        }

        foreach ($data['body_types'] as $typeSlug => $names) {
            foreach (array_values($names) as $i => $name) {
                BodyType::updateOrCreate(
                    ['vehicle_type_id' => $types[$typeSlug]->id, 'slug' => Str::slug($name)],
                    ['name' => $name, 'sort_order' => $i + 1],
                );
            }
        }

        $this->seedSimple(Transmission::class, $data['transmissions']);
        $this->seedSimple(FuelType::class, $data['fuel_types']);
        $this->seedSimple(Condition::class, $data['conditions']);

        foreach ($data['models'] as $typeSlug => $brands) {
            foreach ($brands as $brandName => $models) {
                $brand = Brand::updateOrCreate(['slug' => Str::slug($brandName)], ['name' => $brandName]);

                foreach ($models as $modelName) {
                    VehicleModel::updateOrCreate(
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
    private function seedSimple(string $modelClass, array $names): void
    {
        foreach ($names as $i => $name) {
            $modelClass::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $i + 1]);
        }
    }
}
