<?php

namespace Database\Factories;

use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleType>
 */
class VehicleTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Random names never clash with real types ("Car", "Motorcycle") created explicitly in tests.
            'name' => 'Type '.fake()->unique()->bothify('??##'),
        ];
    }
}
