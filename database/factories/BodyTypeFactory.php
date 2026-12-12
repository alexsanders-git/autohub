<?php

namespace Database\Factories;

use App\Models\BodyType;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BodyType>
 */
class BodyTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_type_id' => VehicleType::factory(),
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
