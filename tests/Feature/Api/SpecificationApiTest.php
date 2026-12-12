<?php

namespace Tests\Feature\Api;

use App\Enums\Color;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Filament\Resources\Transmissions\Pages\ManageTransmissions;
use App\Filament\Resources\VehicleTypes\Pages\EditVehicleType;
use App\Filament\Resources\VehicleTypes\RelationManagers\BodyTypesRelationManager;
use App\Models\BodyType;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Transmission;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class SpecificationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Serialize cached values like the real (file/redis) stores do.
        config(['cache.stores.array.serialize' => true]);
        Cache::purge('array');
    }

    // Body types

    public function test_guest_gets_body_types_of_a_vehicle_type_in_display_order(): void
    {
        $car = VehicleType::factory()->create(['slug' => 'car']);
        $motorcycle = VehicleType::factory()->create(['slug' => 'motorcycle']);
        BodyType::factory()->for($car)->create(['name' => 'Sedan']);
        BodyType::factory()->for($car)->create(['name' => 'Coupe']);
        BodyType::factory()->for($motorcycle)->create(['name' => 'Cruiser']);

        $this->getJson('/api/v1/vehicle-types/car/body-types')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            // Display order, not alphabetical.
            ->assertJsonPath('data.0.name', 'Sedan')
            ->assertJsonPath('data.1.name', 'Coupe')
            ->assertJsonPath('data.0.vehicle_type_id', $car->id)
            ->assertJsonStructure(['data' => [['id', 'vehicle_type_id', 'name', 'slug']]]);

        $this->getJson('/api/v1/vehicle-types/boat/body-types')->assertNotFound();
    }

    public function test_body_types_cache_is_refreshed_after_changes_and_reordering(): void
    {
        $car = VehicleType::factory()->create(['slug' => 'car']);
        $sedan = BodyType::factory()->for($car)->create(['name' => 'Sedan']);
        $coupe = BodyType::factory()->for($car)->create(['name' => 'Coupe']);

        $first = $this->getJson('/api/v1/vehicle-types/car/body-types')->assertOk()->json();
        $this->getJson('/api/v1/vehicle-types/car/body-types')->assertOk()->assertExactJson($first);

        $sedan->update(['name' => 'Saloon']);
        $this->getJson('/api/v1/vehicle-types/car/body-types')->assertJsonPath('data.0.name', 'Saloon');

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(BodyTypesRelationManager::class, ['ownerRecord' => $car, 'pageClass' => EditVehicleType::class])
            ->call('reorderTable', [(string) $coupe->id, (string) $sedan->id]);

        $this->getJson('/api/v1/vehicle-types/car/body-types')->assertJsonPath('data.0.name', 'Coupe');
    }

    // Specifications

    public function test_guest_gets_all_specification_lists(): void
    {
        Transmission::factory()->create(['name' => 'Manual']);
        Transmission::factory()->create(['name' => 'Automatic']);
        FuelType::factory()->create(['name' => 'Diesel']);
        FuelType::factory()->create(['name' => 'Petrol/LPG']);
        Condition::factory()->create(['name' => 'Undamaged']);

        $this->getJson('/api/v1/specifications')
            ->assertOk()
            ->assertJsonPath('data.transmissions.0.name', 'Manual')
            ->assertJsonPath('data.transmissions.1.slug', 'automatic')
            ->assertJsonPath('data.fuel_types.0.slug', 'diesel')
            // A slash separates words in the slug.
            ->assertJsonPath('data.fuel_types.1.slug', 'petrol-lpg')
            ->assertJsonPath('data.conditions.0.slug', 'undamaged')
            ->assertJsonCount(count(DriveType::cases()), 'data.drive_types')
            ->assertJsonPath('data.drive_types.0', ['value' => 'front', 'name' => 'Front-wheel drive'])
            ->assertJsonCount(count(EmissionStandard::cases()), 'data.emission_standards')
            ->assertJsonPath('data.emission_standards.5', ['value' => 'euro_6', 'name' => 'Euro 6'])
            ->assertJsonCount(count(Color::cases()), 'data.colors')
            ->assertJsonPath('data.currencies', [['value' => 'USD', 'name' => 'US Dollar', 'symbol' => '$']])
            ->assertJsonStructure(['data' => ['transmissions' => [['id', 'name', 'slug']]]]);
    }

    public function test_specifications_cache_is_refreshed_after_changes_and_reordering(): void
    {
        $manual = Transmission::factory()->create(['name' => 'Manual']);
        $automatic = Transmission::factory()->create(['name' => 'Automatic']);

        $first = $this->getJson('/api/v1/specifications')->assertOk()->json();
        $this->getJson('/api/v1/specifications')->assertOk()->assertExactJson($first);

        FuelType::factory()->create(['name' => 'Electric']);
        $this->getJson('/api/v1/specifications')->assertJsonPath('data.fuel_types.0.slug', 'electric');

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ManageTransmissions::class)
            ->call('reorderTable', [(string) $automatic->id, (string) $manual->id]);

        $this->getJson('/api/v1/specifications')->assertJsonPath('data.transmissions.0.slug', 'automatic');
    }
}
