<?php

namespace Tests\Feature\Api;

use App\Filament\Resources\VehicleTypes\Pages\ManageVehicleTypes;
use App\Models\Brand;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleApiTest extends TestCase
{
    use RefreshDatabase;

    private VehicleType $car;

    private VehicleType $motorcycle;

    private Brand $bmw;

    private Brand $toyota;

    protected function setUp(): void
    {
        parent::setUp();

        // Serialize cached values like the real (file/redis) stores do.
        config(['cache.stores.array.serialize' => true]);
        Cache::purge('array');

        $this->car = VehicleType::factory()->create(['name' => 'Car', 'slug' => 'car', 'sort_order' => 1]);
        $this->motorcycle = VehicleType::factory()->create(['name' => 'Motorcycle', 'slug' => 'motorcycle', 'sort_order' => 2]);
        $this->bmw = Brand::factory()->create(['name' => 'BMW', 'slug' => 'bmw']);
        $this->toyota = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);

        VehicleModel::factory()->for($this->bmw)->for($this->car, 'vehicleType')->create(['name' => 'X5']);
        VehicleModel::factory()->for($this->bmw)->for($this->car, 'vehicleType')->create(['name' => '3 Series']);
        VehicleModel::factory()->for($this->bmw)->for($this->motorcycle, 'vehicleType')->create(['name' => 'R 1250 GS']);
        VehicleModel::factory()->for($this->toyota)->for($this->car, 'vehicleType')->create(['name' => 'Camry']);
    }

    public function test_guest_gets_vehicle_types_in_display_order(): void
    {
        $this->getJson('/api/v1/vehicle-types')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'car')
            ->assertJsonPath('data.1.slug', 'motorcycle')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
    }

    public function test_guest_gets_all_brands_sorted_by_name(): void
    {
        Brand::factory()->create(['name' => 'Audi']);

        $this->getJson('/api/v1/brands')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Audi')
            ->assertJsonPath('data.1.name', 'BMW')
            ->assertJsonPath('data.2.name', 'Toyota');
    }

    public function test_brands_can_be_filtered_by_vehicle_type(): void
    {
        $this->getJson('/api/v1/brands?vehicle_type=motorcycle')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'bmw');

        $this->getJson('/api/v1/brands?vehicle_type=boat')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('vehicle_type');
    }

    public function test_guest_gets_models_of_a_brand(): void
    {
        $this->getJson('/api/v1/brands/bmw/models')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', '3 Series')
            ->assertJsonPath('data.0.brand_id', $this->bmw->id)
            ->assertJsonStructure(['data' => [['id', 'brand_id', 'vehicle_type_id', 'name', 'slug']]]);

        $this->getJson('/api/v1/brands/bmw/models?vehicle_type=motorcycle')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'R 1250 GS')
            ->assertJsonPath('data.0.vehicle_type_id', $this->motorcycle->id);

        $this->getJson('/api/v1/brands/lada/models')->assertNotFound();
    }

    public function test_cached_lists_are_served_on_repeated_requests(): void
    {
        foreach (['/api/v1/vehicle-types', '/api/v1/brands?vehicle_type=car', '/api/v1/brands/bmw/models'] as $url) {
            $first = $this->getJson($url)->assertOk()->json();

            $this->getJson($url)->assertOk()->assertExactJson($first);
        }
    }

    public function test_changes_refresh_all_cached_lists(): void
    {
        $this->getJson('/api/v1/brands?vehicle_type=motorcycle')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/brands/toyota/models')->assertJsonCount(1, 'data');

        // A new Toyota motorcycle model changes both the filtered brands and Toyota's models.
        VehicleModel::factory()->for($this->toyota)->for($this->motorcycle, 'vehicleType')->create();

        $this->getJson('/api/v1/brands?vehicle_type=motorcycle')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/brands/toyota/models')->assertJsonCount(2, 'data');

        $this->bmw->update(['name' => 'BMW Group']);
        $this->getJson('/api/v1/brands')->assertJsonPath('data.0.name', 'BMW Group');
    }

    public function test_reordering_types_in_admin_panel_refreshes_types_list(): void
    {
        $this->getJson('/api/v1/vehicle-types')->assertJsonPath('data.0.slug', 'car');

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ManageVehicleTypes::class)
            ->call('reorderTable', [(string) $this->motorcycle->id, (string) $this->car->id]);

        $this->getJson('/api/v1/vehicle-types')->assertJsonPath('data.0.slug', 'motorcycle');
    }
}
