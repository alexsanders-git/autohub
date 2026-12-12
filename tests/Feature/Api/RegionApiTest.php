<?php

namespace Tests\Feature\Api;

use App\Filament\Resources\Regions\Pages\ListRegions;
use App\Models\City;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class RegionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Serialize cached values like the real (file/redis) stores do, so values that
        // cannot be restored with 'serializable_classes' => false are caught here.
        config(['cache.stores.array.serialize' => true]);
        Cache::purge('array');
    }

    public function test_cached_regions_list_is_served_on_repeated_requests(): void
    {
        $region = Region::factory()->create(['name' => 'San Andreas']);
        City::factory()->for($region)->create(['name' => 'Los Santos']);

        $first = $this->getJson('/api/v1/regions')->assertOk()->json();

        $this->getJson('/api/v1/regions')
            ->assertOk()
            ->assertExactJson($first)
            ->assertJsonPath('data.0.cities.0.name', 'Los Santos');
    }

    public function test_guest_gets_regions_in_display_order_with_sorted_cities(): void
    {
        $second = Region::factory()->create(['name' => 'Liberty', 'sort_order' => 2]);
        $first = Region::factory()->create(['name' => 'San Andreas', 'sort_order' => 1]);
        City::factory()->for($first)->create(['name' => 'San Fierro']);
        City::factory()->for($first)->create(['name' => 'Los Santos']);

        $this->getJson('/api/v1/regions')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'San Andreas')
            ->assertJsonPath('data.0.cities.0.name', 'Los Santos')
            ->assertJsonPath('data.0.cities.1.name', 'San Fierro')
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.cities', [])
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'cities' => [['id', 'region_id', 'name', 'slug']]]]]);
    }

    public function test_regions_list_is_cached_and_refreshed_after_changes(): void
    {
        $region = Region::factory()->create(['name' => 'Liberty']);
        $this->getJson('/api/v1/regions')->assertJsonCount(0, 'data.0.cities');

        // Creating a city clears the cache.
        City::factory()->for($region)->create(['name' => 'Broker']);
        $this->getJson('/api/v1/regions')->assertJsonPath('data.0.cities.0.name', 'Broker');

        // Renaming a region clears the cache.
        $region->update(['name' => 'Liberty State']);
        $this->getJson('/api/v1/regions')->assertJsonPath('data.0.name', 'Liberty State');
    }

    public function test_reordering_in_admin_panel_refreshes_regions_list(): void
    {
        [$first, $second] = Region::factory()->count(2)->create();
        $this->getJson('/api/v1/regions')->assertJsonPath('data.0.id', $first->id);

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListRegions::class)
            ->call('reorderTable', [(string) $second->id, (string) $first->id]);

        $this->getJson('/api/v1/regions')->assertJsonPath('data.0.id', $second->id);
    }

    public function test_guest_gets_cities_of_region_by_slug(): void
    {
        $region = Region::factory()->create(['slug' => 'san-andreas']);
        City::factory()->for($region)->create(['name' => 'Los Santos']);
        City::factory()->for($region)->create(['name' => 'Las Venturas']);
        City::factory()->create(['name' => 'Liberty City']);

        $this->getJson('/api/v1/regions/san-andreas/cities')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Las Venturas')
            ->assertJsonPath('data.0.region_id', $region->id);
    }

    public function test_cities_can_be_searched_by_name(): void
    {
        $region = Region::factory()->create(['slug' => 'san-andreas']);
        City::factory()->for($region)->create(['name' => 'Los Santos']);
        City::factory()->for($region)->create(['name' => 'San Fierro']);

        $this->getJson('/api/v1/regions/san-andreas/cities?search=san')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/regions/san-andreas/cities?search=fier')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'San Fierro');
    }

    public function test_unknown_region_returns_404(): void
    {
        $this->getJson('/api/v1/regions/atlantis/cities')->assertNotFound();
    }
}
