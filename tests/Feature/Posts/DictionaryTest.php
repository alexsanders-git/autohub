<?php

namespace Tests\Feature\Posts;

use App\Models\Brand;
use App\Models\Region;
use App\Models\VehicleType;
use Database\Seeders\RegionSeeder;
use Database\Seeders\VehicleDictionarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DictionaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([VehicleDictionarySeeder::class, RegionSeeder::class]);
    }

    public function test_seeders_can_run_twice_without_duplicates(): void
    {
        $brands = Brand::count();

        $this->seed([VehicleDictionarySeeder::class, RegionSeeder::class]);

        $this->assertSame($brands, Brand::count());
    }

    public function test_vehicle_types_and_their_body_types(): void
    {
        $this->getJson('/api/v1/dictionaries/vehicle-types')
            ->assertOk()
            ->assertJsonPath('data.*.slug', ['car', 'truck', 'motorcycle']);

        $moto = VehicleType::firstWhere('slug', 'motorcycle');

        $this->getJson("/api/v1/dictionaries/vehicle-types/{$moto->id}/body-types")
            ->assertOk()
            ->assertJsonFragment(['slug' => 'cruiser'])
            ->assertJsonMissing(['slug' => 'sedan']);
    }

    public function test_brands_are_filtered_by_vehicle_type(): void
    {
        $moto = VehicleType::firstWhere('slug', 'motorcycle');

        $this->getJson("/api/v1/dictionaries/brands?vehicle_type_id={$moto->id}")
            ->assertOk()
            ->assertJsonFragment(['slug' => 'bmw'])
            ->assertJsonMissing(['slug' => 'toyota']);
    }

    public function test_models_are_filtered_by_vehicle_type(): void
    {
        $bmw = Brand::firstWhere('slug', 'bmw');
        $moto = VehicleType::firstWhere('slug', 'motorcycle');

        $this->getJson("/api/v1/dictionaries/brands/{$bmw->id}/models?vehicle_type_id={$moto->id}")
            ->assertOk()
            ->assertJsonFragment(['name' => 'R 1250 GS'])
            ->assertJsonMissing(['name' => 'X5']);
    }

    public function test_simple_dictionaries(): void
    {
        $this->getJson('/api/v1/dictionaries/transmissions')->assertOk()->assertJsonFragment(['slug' => 'automatic']);
        $this->getJson('/api/v1/dictionaries/fuel-types')->assertOk()->assertJsonFragment(['slug' => 'electric']);
        $this->getJson('/api/v1/dictionaries/conditions')->assertOk()->assertJsonFragment(['slug' => 'not-running']);
    }

    public function test_regions_and_cities(): void
    {
        $this->getJson('/api/v1/dictionaries/regions')->assertOk()->assertJsonFragment(['name' => 'San Andreas']);

        $leonida = Region::firstWhere('slug', 'leonida');

        $this->getJson("/api/v1/dictionaries/regions/{$leonida->id}/cities")
            ->assertOk()
            ->assertJsonFragment(['name' => 'Vice City'])
            ->assertJsonMissing(['name' => 'Los Santos']);
    }

    public function test_attributes(): void
    {
        $this->getJson('/api/v1/dictionaries/attributes')
            ->assertOk()
            ->assertJsonPath('data.drive_types.0', ['value' => 'front', 'label' => 'Front-wheel drive'])
            ->assertJsonPath('data.emission_standards.5', ['value' => 'euro_6', 'label' => 'Euro 6'])
            ->assertJsonPath('data.currencies.0.value', 'USD');
    }
}
