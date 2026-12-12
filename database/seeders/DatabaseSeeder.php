<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Model events must stay enabled here: Post builds its title and slug in model events.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Reference data, needed in every environment.
            VehicleDictionarySeeder::class,
            RegionSeeder::class,

            // Local only (the seeders check the environment themselves).
            AdminSeeder::class,
            DemoPostSeeder::class,
        ]);
    }
}
