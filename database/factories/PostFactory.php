<?php

namespace Database\Factories;

use App\Enums\Color;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use App\Models\BodyType;
use App\Models\City;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Post;
use App\Models\Transmission;
use App\Models\User;
use App\Models\VehicleModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds consistent posts from existing dictionaries (model -> brand and type, city -> region).
 * Missing required dictionaries (e.g. in tests) are created with their factories.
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
        $model = VehicleModel::with('vehicleType')->inRandomOrder()->first() ?? VehicleModel::factory()->create();
        $city = City::inRandomOrder()->first() ?? City::factory()->create();
        $fuel = FuelType::inRandomOrder()->first();
        $isElectric = $fuel?->slug === 'electric';
        $isCar = $model->vehicleType->slug === 'car';

        return [
            'user_id' => User::factory(),
            'vehicle_type_id' => $model->vehicle_type_id,
            'brand_id' => $model->brand_id,
            'vehicle_model_id' => $model->id,
            'body_type_id' => BodyType::where('vehicle_type_id', $model->vehicle_type_id)->inRandomOrder()->value('id'),
            'transmission_id' => Transmission::inRandomOrder()->value('id'),
            'fuel_type_id' => $fuel?->id,
            'condition_id' => Condition::inRandomOrder()->value('id') ?? Condition::factory(),
            'region_id' => $city->region_id,
            'city_id' => $city->id,
            'description' => fake()->paragraphs(2, true),
            'year' => fake()->numberBetween(2005, (int) date('Y')),
            'mileage' => fake()->numberBetween(1, 300) * 1000,
            // Valid VIN characters only (no I, O, Q), so demo posts can be saved in the admin panel.
            'vin' => fake()->boolean(70) ? fake()->regexify('[A-HJ-NPR-Z0-9]{17}') : null,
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
     * Status and life cycle dates are not fillable, so they are set after making.
     */
    public function published(): static
    {
        return $this->afterMaking(function (Post $post) {
            $post->status = PostStatus::Active;
            $post->published_at = fake()->dateTimeBetween('-30 days');
            $post->expires_at = (clone $post->published_at)->addDays(config('posts.active_days'));
        });
    }

    public function status(PostStatus $status): static
    {
        return $this->afterMaking(function (Post $post) use ($status) {
            $post->status = $status;
            $post->published_at = in_array($status, [PostStatus::Active, PostStatus::Sold], true)
                ? fake()->dateTimeBetween('-30 days')
                : null;
            $post->expires_at = $status === PostStatus::Active ? (clone $post->published_at)->addDays(config('posts.active_days')) : null;
            $post->sold_at = $status === PostStatus::Sold ? now()->subDays(fake()->numberBetween(1, 20)) : null;
        });
    }
}
