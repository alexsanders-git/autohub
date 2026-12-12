<?php

namespace Database\Factories;

use App\Enums\Color;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\City;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Post;
use App\Models\Region;
use App\Models\Transmission;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds consistent posts from existing dictionaries (model -> brand/type, city -> region).
 * When the dictionaries are empty (e.g. in tests) a minimal set is created.
 *
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $model = VehicleModel::inRandomOrder()->first() ?? self::createMinimalDictionaries();
        $city = City::inRandomOrder()->first();
        $isCar = $model->vehicleType->slug === 'car';
        $fuel = FuelType::inRandomOrder()->first();
        $isElectric = $fuel?->slug === 'electric';

        return [
            'user_id' => User::factory(),
            'vehicle_type_id' => $model->vehicle_type_id,
            'brand_id' => $model->brand_id,
            'vehicle_model_id' => $model->id,
            'body_type_id' => BodyType::where('vehicle_type_id', $model->vehicle_type_id)->inRandomOrder()->value('id'),
            'transmission_id' => Transmission::inRandomOrder()->value('id'),
            'fuel_type_id' => $fuel?->id,
            'condition_id' => Condition::inRandomOrder()->value('id'),
            'region_id' => $city->region_id,
            'city_id' => $city->id,
            'description' => fake()->paragraphs(2, true),
            'year' => fake()->numberBetween(2005, (int) date('Y')),
            'mileage' => fake()->numberBetween(1, 300) * 1000,
            'vin' => fake()->boolean(70) ? strtoupper(fake()->bothify(str_repeat('?', 3).str_repeat('#', 14))) : null,
            'price' => fake()->numberBetween(20, 600) * 100,
            'currency' => 'USD',
            'is_negotiable' => fake()->boolean(),
            'is_exchange_possible' => fake()->boolean(20),
            'engine_power' => fake()->numberBetween(70, 450),
            'engine_volume' => $isElectric ? null : fake()->randomElement([1000, 1400, 1600, 1998, 2500, 3000, 4400]),
            'emission_standard' => $isElectric ? null : fake()->randomElement(EmissionStandard::cases()),
            'drive_type' => fake()->randomElement(DriveType::cases()),
            'doors' => $isCar ? fake()->randomElement([2, 3, 4, 5]) : null,
            'color' => fake()->randomElement(Color::cases()),
        ];
    }

    /**
     * Status and published_at are not fillable, so they are set after making.
     */
    public function published(): static
    {
        return $this->afterMaking(function (Post $post) {
            $post->status = PostStatus::Active;
            $post->published_at = fake()->dateTimeBetween('-30 days');
        });
    }

    public function status(PostStatus $status): static
    {
        return $this->afterMaking(function (Post $post) use ($status) {
            $post->status = $status;
            $post->published_at = $status === PostStatus::Active ? now() : null;
        });
    }

    private static function createMinimalDictionaries(): VehicleModel
    {
        $type = VehicleType::create(['name' => 'Car', 'slug' => 'car']);
        $brand = Brand::create(['name' => 'Toyota', 'slug' => 'toyota']);
        BodyType::create(['vehicle_type_id' => $type->id, 'name' => 'Sedan', 'slug' => 'sedan']);
        Transmission::create(['name' => 'Automatic', 'slug' => 'automatic']);
        FuelType::create(['name' => 'Petrol', 'slug' => 'petrol']);
        Condition::create(['name' => 'Undamaged', 'slug' => 'undamaged']);
        $region = Region::create(['name' => 'San Andreas', 'slug' => 'san-andreas']);
        City::create(['region_id' => $region->id, 'name' => 'Los Santos', 'slug' => 'los-santos']);

        return VehicleModel::create([
            'brand_id' => $brand->id,
            'vehicle_type_id' => $type->id,
            'name' => 'Camry',
            'slug' => 'camry',
        ]);
    }
}
