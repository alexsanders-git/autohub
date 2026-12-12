<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Brands\Pages\CreateBrand;
use App\Filament\Resources\Brands\Pages\EditBrand;
use App\Filament\Resources\Brands\Pages\ListBrands;
use App\Filament\Resources\Brands\RelationManagers\ModelsRelationManager;
use App\Filament\Resources\VehicleModels\Pages\ManageVehicleModels;
use App\Filament\Resources\VehicleTypes\Pages\ManageVehicleTypes;
use App\Models\Brand;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Database\Seeders\VehicleSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_pages_render(): void
    {
        $brand = Brand::factory()->create();

        $this->get('/admin/vehicle-types')->assertOk();
        $this->get('/admin/brands')->assertOk();
        $this->get('/admin/brands/create')->assertOk();
        $this->get("/admin/brands/{$brand->id}/edit")->assertOk();
        $this->get('/admin/models')->assertOk();
    }

    public function test_regular_user_cannot_open_vehicle_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/vehicle-types')->assertForbidden();
        $this->get('/admin/brands')->assertForbidden();
        $this->get('/admin/models')->assertForbidden();
    }

    // Vehicle types

    public function test_admin_can_create_and_edit_vehicle_type(): void
    {
        Livewire::test(ManageVehicleTypes::class)
            ->callAction(CreateAction::class, data: ['name' => 'Bus'])
            ->assertHasNoActionErrors();

        $type = VehicleType::where('slug', 'bus')->firstOrFail();

        Livewire::test(ManageVehicleTypes::class)
            ->callTableAction(EditAction::class, $type, data: ['name' => 'Buses', 'slug' => 'buses'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('buses', $type->refresh()->slug);
    }

    public function test_vehicle_types_can_be_reordered(): void
    {
        [$first, $second] = VehicleType::factory()->count(2)->create();

        Livewire::test(ManageVehicleTypes::class)
            ->call('reorderTable', [(string) $second->id, (string) $first->id]);

        $this->assertLessThan($first->refresh()->sort_order, $second->refresh()->sort_order);
    }

    public function test_vehicle_type_with_models_cannot_be_deleted(): void
    {
        $used = VehicleType::factory()->create();
        VehicleModel::factory()->for($used)->create();
        $empty = VehicleType::factory()->create();

        Livewire::test(ManageVehicleTypes::class)
            ->callTableAction(DeleteAction::class, $used)
            ->assertNotified('This vehicle type still has models. Delete or move them first.');

        Livewire::test(ManageVehicleTypes::class)
            ->callTableAction(DeleteAction::class, $empty);

        $this->assertModelExists($used);
        $this->assertModelMissing($empty);
    }

    // Brands

    public function test_admin_can_create_brand_with_generated_slug(): void
    {
        Livewire::test(CreateBrand::class)
            ->fillForm(['name' => 'Mercedes-Benz'])
            ->assertSchemaStateSet(['slug' => 'mercedes-benz'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('brands', ['name' => 'Mercedes-Benz', 'slug' => 'mercedes-benz']);

        Livewire::test(CreateBrand::class)
            ->fillForm(['name' => 'Mercedes-Benz'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    public function test_brands_can_be_filtered_by_vehicle_type(): void
    {
        $motorcycle = VehicleType::factory()->create(['name' => 'Motorcycle']);
        $car = VehicleType::factory()->create(['name' => 'Car']);
        $ducati = Brand::factory()->has(VehicleModel::factory()->for($motorcycle, 'vehicleType'), 'models')->create();
        $toyota = Brand::factory()->has(VehicleModel::factory()->for($car, 'vehicleType'), 'models')->create();

        Livewire::test(ListBrands::class)
            ->filterTable('vehicle_type', $motorcycle->id)
            ->assertCanSeeTableRecords([$ducati])
            ->assertCanNotSeeTableRecords([$toyota]);
    }

    public function test_brand_with_models_cannot_be_deleted(): void
    {
        $used = Brand::factory()->has(VehicleModel::factory()->count(2), 'models')->create();
        $empty = Brand::factory()->create();

        Livewire::test(ListBrands::class)
            ->callTableAction(DeleteAction::class, $used)
            ->assertNotified('This brand still has models. Delete them first.');

        Livewire::test(ListBrands::class)
            ->callTableBulkAction(DeleteBulkAction::class, [$used, $empty]);

        $this->assertModelExists($used);
        $this->assertSame(2, $used->models()->count());
        $this->assertModelMissing($empty);
    }

    public function test_models_relation_manager_manages_models_of_the_brand(): void
    {
        $car = VehicleType::factory()->create(['name' => 'Car']);
        $motorcycle = VehicleType::factory()->create(['name' => 'Motorcycle']);
        $bmw = Brand::factory()->create(['name' => 'BMW']);
        $x5 = VehicleModel::factory()->for($bmw)->for($car, 'vehicleType')->create(['name' => 'X5']);
        $other = VehicleModel::factory()->create();

        $component = fn () => Livewire::test(ModelsRelationManager::class, [
            'ownerRecord' => $bmw,
            'pageClass' => EditBrand::class,
        ]);

        $component()
            ->assertCanSeeTableRecords([$x5])
            ->assertCanNotSeeTableRecords([$other]);

        $component()
            ->callTableAction(CreateAction::class, data: ['vehicle_type_id' => $motorcycle->id, 'name' => 'R 1250 GS'])
            ->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('vehicle_models', [
            'brand_id' => $bmw->id, 'vehicle_type_id' => $motorcycle->id, 'slug' => 'r-1250-gs',
        ]);

        // The same slug is allowed for another vehicle type of the brand...
        $component()
            ->callTableAction(CreateAction::class, data: ['vehicle_type_id' => $motorcycle->id, 'name' => 'X5'])
            ->assertHasNoTableActionErrors();

        // ...but not twice for the same brand and type.
        $component()
            ->callTableAction(CreateAction::class, data: ['vehicle_type_id' => $car->id, 'name' => 'X5', 'slug' => 'x5'])
            ->assertHasTableActionErrors(['slug' => 'unique']);

        $component()->callTableAction(DeleteAction::class, $x5);
        $this->assertModelMissing($x5);
    }

    // Models

    public function test_models_page_creates_filters_edits_and_deletes_models(): void
    {
        $car = VehicleType::factory()->create(['name' => 'Car']);
        $truck = VehicleType::factory()->create(['name' => 'Truck']);
        $ford = Brand::factory()->create(['name' => 'Ford']);
        $toyota = Brand::factory()->create(['name' => 'Toyota']);
        VehicleModel::factory()->for($toyota)->for($car, 'vehicleType')->create(['name' => 'Camry']);

        Livewire::test(ManageVehicleModels::class)
            ->callAction(CreateAction::class, data: ['brand_id' => $ford->id, 'vehicle_type_id' => $truck->id, 'name' => 'Transit'])
            ->assertHasNoActionErrors();

        // A brand may have a model with the same slug only once per vehicle type.
        Livewire::test(ManageVehicleModels::class)
            ->callAction(CreateAction::class, data: ['brand_id' => $ford->id, 'vehicle_type_id' => $truck->id, 'name' => 'Transit'])
            ->assertHasActionErrors(['slug' => 'unique']);

        // Another brand may use the same slug.
        Livewire::test(ManageVehicleModels::class)
            ->callAction(CreateAction::class, data: ['brand_id' => $toyota->id, 'vehicle_type_id' => $truck->id, 'name' => 'Transit'])
            ->assertHasNoActionErrors();

        $transit = VehicleModel::where('brand_id', $ford->id)->where('slug', 'transit')->firstOrFail();
        $camry = VehicleModel::where('slug', 'camry')->firstOrFail();

        Livewire::test(ManageVehicleModels::class)
            ->filterTable('brand', $ford->id)
            ->assertCanSeeTableRecords([$transit])
            ->assertCanNotSeeTableRecords([$camry])
            ->filterTable('brand', null)
            ->filterTable('vehicleType', $car->id)
            ->assertCanSeeTableRecords([$camry])
            ->assertCanNotSeeTableRecords([$transit]);

        Livewire::test(ManageVehicleModels::class)
            ->callTableAction(EditAction::class, $transit, data: ['name' => 'Transit Custom', 'slug' => 'transit-custom'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('transit-custom', $transit->refresh()->slug);

        Livewire::test(ManageVehicleModels::class)
            ->callTableAction(DeleteAction::class, $transit);
        $this->assertModelMissing($transit);
    }

    public function test_vehicle_seeder_is_idempotent(): void
    {
        $this->seed(VehicleSeeder::class);
        $counts = [VehicleType::count(), Brand::count(), VehicleModel::count()];

        $this->seed(VehicleSeeder::class);

        $this->assertSame(3, $counts[0]);
        $this->assertGreaterThan(0, $counts[1]);
        $this->assertGreaterThan(0, $counts[2]);
        $this->assertSame($counts, [VehicleType::count(), Brand::count(), VehicleModel::count()]);
        // Brands are shared between types: BMW has both cars and motorcycles.
        $this->assertSame(2, Brand::where('slug', 'bmw')->firstOrFail()->models()->distinct()->count('vehicle_type_id'));
    }
}
