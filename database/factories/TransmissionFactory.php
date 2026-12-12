<?php

namespace Database\Factories;

use App\Models\Transmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transmission>
 */
class TransmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
