<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Cities\Pages\ManageCities;
use App\Filament\Resources\Regions\Pages\CreateRegion;
use App\Filament\Resources\Regions\Pages\EditRegion;
use App\Filament\Resources\Regions\Pages\ListRegions;
use App\Filament\Resources\Regions\RelationManagers\CitiesRelationManager;
use App\Models\City;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RegionSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_pages_render(): void
    {
        $region = Region::factory()->create();

        $this->get('/admin/regions')->assertOk();
        $this->get('/admin/regions/create')->assertOk();
        $this->get("/admin/regions/{$region->id}/edit")->assertOk();
        $this->get('/admin/cities')->assertOk();
    }

    public function test_regular_user_cannot_open_regions(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/regions')->assertForbidden();
    }

    public function test_admin_can_create_region_with_generated_slug(): void
    {
        $existing = Region::factory()->create();

        Livewire::test(CreateRegion::class)
            ->fillForm(['name' => 'San Andreas'])
            ->assertSchemaStateSet(['slug' => 'san-andreas'])
            ->call('create')
            ->assertHasNoFormErrors();

        $region = Region::where('slug', 'san-andreas')->firstOrFail();
        $this->assertSame('San Andreas', $region->name);
        // New regions go to the end of the list.
        $this->assertGreaterThan($existing->sort_order, $region->sort_order);
    }

    public function test_region_slug_is_validated(): void
    {
        Region::factory()->create(['name' => 'Liberty', 'slug' => 'liberty']);

        Livewire::test(CreateRegion::class)
            ->fillForm(['name' => 'Liberty', 'slug' => 'liberty'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        Livewire::test(CreateRegion::class)
            ->fillForm(['name' => 'Bad slug', 'slug' => 'Bad Slug!'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'regex']);
    }

    public function test_admin_can_edit_region(): void
    {
        $region = Region::factory()->create();

        Livewire::test(EditRegion::class, ['record' => $region->getRouteKey()])
            ->fillForm(['name' => 'North Yankton', 'slug' => 'north-yankton'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('north-yankton', $region->refresh()->slug);
    }

    public function test_empty_region_can_be_deleted_from_the_table(): void
    {
        $region = Region::factory()->create();

        Livewire::test(ListRegions::class)
            ->callTableAction(DeleteAction::class, $region);

        $this->assertModelMissing($region);
    }

    public function test_region_with_cities_cannot_be_deleted(): void
    {
        $region = Region::factory()->has(City::factory()->count(2))->create();
        $empty = Region::factory()->create();

        Livewire::test(ListRegions::class)
            ->callTableAction(DeleteAction::class, $region)
            ->assertNotified('This region still has cities. Delete or move them first.');

        Livewire::test(ListRegions::class)
            ->callTableBulkAction(DeleteBulkAction::class, [$region, $empty]);

        $this->assertModelExists($region);
        $this->assertSame(2, $region->cities()->count());
        $this->assertModelMissing($empty);
    }

    public function test_regions_can_be_reordered(): void
    {
        [$first, $second] = Region::factory()->count(2)->create();

        Livewire::test(ListRegions::class)
            ->call('reorderTable', [(string) $second->id, (string) $first->id]);

        $this->assertLessThan($first->refresh()->sort_order, $second->refresh()->sort_order);
    }

    public function test_cities_relation_manager_manages_cities_of_the_region(): void
    {
        $region = Region::factory()->create();
        $city = City::factory()->for($region)->create(['name' => 'Los Santos']);
        $other = City::factory()->create(['name' => 'Elsewhere']);

        $component = Livewire::test(CitiesRelationManager::class, [
            'ownerRecord' => $region,
            'pageClass' => EditRegion::class,
        ]);

        $component->assertCanSeeTableRecords([$city])
            ->assertCanNotSeeTableRecords([$other]);

        $component->callTableAction(CreateAction::class, data: ['name' => 'San Fierro'])
            ->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('cities', ['region_id' => $region->id, 'slug' => 'san-fierro']);

        // The slug must be unique within the region.
        $component->callTableAction(CreateAction::class, data: ['name' => 'Los Santos', 'slug' => 'los-santos'])
            ->assertHasTableActionErrors(['slug' => 'unique']);

        Livewire::test(CitiesRelationManager::class, ['ownerRecord' => $region, 'pageClass' => EditRegion::class])
            ->callTableAction(DeleteAction::class, $city);
        $this->assertModelMissing($city);
    }

    public function test_cities_page_creates_edits_and_deletes_cities(): void
    {
        $liberty = Region::factory()->create(['name' => 'Liberty']);
        $alderney = Region::factory()->create(['name' => 'Alderney']);
        City::factory()->for($liberty)->create(['name' => 'Broker', 'slug' => 'broker']);

        // The same slug is allowed in another region.
        Livewire::test(ManageCities::class)
            ->callAction(CreateAction::class, data: ['region_id' => $alderney->id, 'name' => 'Broker'])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('cities', ['region_id' => $alderney->id, 'slug' => 'broker']);

        // ...but not twice in the same region.
        Livewire::test(ManageCities::class)
            ->callAction(CreateAction::class, data: ['region_id' => $liberty->id, 'name' => 'Broker', 'slug' => 'broker'])
            ->assertHasActionErrors(['slug' => 'unique']);

        $city = City::where('region_id', $alderney->id)->firstOrFail();

        Livewire::test(ManageCities::class)
            ->filterTable('region', $alderney->id)
            ->assertCanSeeTableRecords([$city])
            ->callTableAction(EditAction::class, $city, data: ['name' => 'Alderney City', 'slug' => 'alderney-city'])
            ->assertHasNoTableActionErrors()
            ->callTableAction(DeleteAction::class, $city);

        $this->assertModelMissing($city);
    }

    public function test_region_seeder_is_idempotent(): void
    {
        $this->seed(RegionSeeder::class);
        $regions = Region::count();
        $cities = City::count();

        $this->seed(RegionSeeder::class);

        $this->assertGreaterThan(0, $regions);
        $this->assertGreaterThan(0, $cities);
        $this->assertSame($regions, Region::count());
        $this->assertSame($cities, City::count());
    }
}
