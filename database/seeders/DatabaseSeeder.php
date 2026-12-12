<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Reference data, needed in every environment.
            RegionSeeder::class,
            VehicleSeeder::class,

            // Local only (the seeder checks the environment itself).
            AdminSeeder::class,
        ]);
    }
}
