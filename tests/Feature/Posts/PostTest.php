<?php

namespace Tests\Feature\Posts;

use App\Enums\PostStatus;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\City;
use App\Models\Condition;
use App\Models\Post;
use App\Models\Region;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Database\Seeders\RegionSeeder;
use Database\Seeders\VehicleDictionarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([VehicleDictionarySeeder::class, RegionSeeder::class]);
    }

    /**
     * A valid payload: Toyota Camry 2018 sedan in Los Santos, San Andreas.
     */
    private function payload(array $overrides = []): array
    {
        $car = VehicleType::firstWhere('slug', 'car');
        $toyota = Brand::firstWhere('slug', 'toyota');
        $region = Region::firstWhere('slug', 'san-andreas');

        return array_merge([
            'vehicle_type_id' => $car->id,
            'brand_id' => $toyota->id,
            'vehicle_model_id' => $toyota->vehicleModels()->where('slug', 'camry')->value('id'),
            'body_type_id' => BodyType::where('vehicle_type_id', $car->id)->where('slug', 'sedan')->value('id'),
            'condition_id' => Condition::firstWhere('slug', 'undamaged')->id,
            'region_id' => $region->id,
            'city_id' => $region->cities()->where('slug', 'los-santos')->value('id'),
            'year' => 2018,
            'mileage' => 85000,
            'vin' => 'jtnb11hk0j3000001',
            'price' => 15500,
            'is_negotiable' => true,
            'engine_power' => 181,
            'engine_volume' => 2494,
            'emission_standard' => 'euro_6',
            'drive_type' => 'front',
            'doors' => 4,
            'color' => 'white',
        ], $overrides);
    }

    private function actingWithToken(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    public function test_verified_user_can_create_post_with_generated_title_and_slug(): void
    {
        $user = User::factory()->create();

        $response = $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload());

        $id = $response->json('data.id');
        $response->assertCreated()
            ->assertJsonPath('data.title', 'Toyota Camry 2018')
            ->assertJsonPath('data.slug', "toyota-camry-2018-{$id}")
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.vin', 'JTNB11HK0J3000001')
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.brand.name', 'Toyota')
            ->assertJsonPath('data.city.name', 'Los Santos')
            ->assertJsonPath('data.seller.id', $user->id);

        $this->assertNotNull(Post::find($id)->published_at);
    }

    public function test_post_can_be_saved_as_draft(): void
    {
        $user = User::factory()->create();

        $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload(['status' => 'draft']))
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null);
    }

    public function test_unverified_user_cannot_create_post(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload())->assertForbidden();
    }

    public function test_guest_cannot_create_post(): void
    {
        $this->postJson('/api/v1/posts', $this->payload())->assertUnauthorized();
    }

    public function test_related_dictionaries_must_match(): void
    {
        $user = User::factory()->create();
        $bmwMotorcycle = VehicleModel::whereHas('brand', fn ($q) => $q->where('slug', 'bmw'))
            ->whereHas('vehicleType', fn ($q) => $q->where('slug', 'motorcycle'))
            ->first();
        $truckBody = BodyType::whereHas('vehicleType', fn ($q) => $q->where('slug', 'truck'))->first();
        $libertyCity = City::firstWhere('slug', 'liberty-city');

        $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload([
            'vehicle_model_id' => $bmwMotorcycle->id,
            'body_type_id' => $truckBody->id,
            'city_id' => $libertyCity->id,
            'vin' => 'ABC',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_model_id', 'body_type_id', 'city_id', 'vin']);
    }

    public function test_author_cannot_set_admin_only_status(): void
    {
        $user = User::factory()->create();

        $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload(['status' => 'rejected']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_publishing_goes_to_pending_when_moderation_is_enabled(): void
    {
        config(['posts.moderation' => true]);
        $user = User::factory()->create();

        $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.published_at', null);
    }

    public function test_title_and_slug_follow_model_changes(): void
    {
        $user = User::factory()->create();
        $id = $this->actingWithToken($user)->postJson('/api/v1/posts', $this->payload())->json('data.id');
        $corolla = Brand::firstWhere('slug', 'toyota')->vehicleModels()->where('slug', 'corolla')->value('id');

        $this->actingWithToken($user)->putJson("/api/v1/posts/{$id}", $this->payload([
            'vehicle_model_id' => $corolla,
            'year' => 2020,
        ]))
            ->assertOk()
            ->assertJsonPath('data.title', 'Toyota Corolla 2020')
            ->assertJsonPath('data.slug', "toyota-corolla-2020-{$id}");
    }

    public function test_only_author_or_admin_can_update_and_delete(): void
    {
        $post = Post::factory()->published()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingWithToken($stranger)->putJson("/api/v1/posts/{$post->id}", $this->payload())->assertForbidden();
        $this->actingWithToken($stranger)->deleteJson("/api/v1/posts/{$post->id}")->assertForbidden();

        $this->actingWithToken($admin)->putJson("/api/v1/posts/{$post->id}", $this->payload(['status' => 'rejected']))
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_author_cannot_change_status_of_rejected_post(): void
    {
        $post = Post::factory()->status(PostStatus::Rejected)->create();

        $this->actingWithToken($post->user)->putJson("/api/v1/posts/{$post->id}", $this->payload(['status' => 'active']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_delete_is_soft(): void
    {
        $post = Post::factory()->published()->create();

        $this->actingWithToken($post->user)->deleteJson("/api/v1/posts/{$post->id}")->assertNoContent();

        $this->assertSoftDeleted($post);
        $this->getJson("/api/v1/posts/{$post->id}")->assertNotFound();
    }

    public function test_public_list_contains_only_published_posts(): void
    {
        Post::factory()->count(3)->published()->create();
        Post::factory()->status(PostStatus::Draft)->create();
        Post::factory()->status(PostStatus::Sold)->create();

        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data' => [['id', 'title', 'slug', 'price', 'brand', 'model', 'city', 'seller']], 'links', 'meta']);
    }

    public function test_post_can_be_opened_by_id_or_slug(): void
    {
        $post = Post::factory()->published()->create();

        $this->getJson("/api/v1/posts/{$post->id}")->assertOk()->assertJsonPath('data.id', $post->id);
        $this->getJson("/api/v1/posts/{$post->slug}")->assertOk()->assertJsonPath('data.id', $post->id);
    }

    public function test_unpublished_post_is_visible_only_to_author_and_admin(): void
    {
        $post = Post::factory()->status(PostStatus::Draft)->create();

        $this->getJson("/api/v1/posts/{$post->id}")->assertNotFound();
        $this->actingWithToken(User::factory()->create())->getJson("/api/v1/posts/{$post->id}")->assertNotFound();
        $this->actingWithToken($post->user)->getJson("/api/v1/posts/{$post->id}")->assertOk();
        $this->actingWithToken(User::factory()->admin()->create())->getJson("/api/v1/posts/{$post->id}")->assertOk();
    }

    public function test_views_are_counted_once_per_viewer_and_not_for_author(): void
    {
        $post = Post::factory()->published()->create();
        $updatedAt = $post->fresh()->updated_at;

        $this->getJson("/api/v1/posts/{$post->id}")->assertJsonPath('data.views_count', 1);
        $this->getJson("/api/v1/posts/{$post->id}")->assertJsonPath('data.views_count', 1);
        $this->actingWithToken($post->user)->getJson("/api/v1/posts/{$post->id}")->assertJsonPath('data.views_count', 1);
        $this->actingWithToken(User::factory()->create())->getJson("/api/v1/posts/{$post->id}")->assertJsonPath('data.views_count', 2);

        $this->assertEquals($updatedAt, $post->fresh()->updated_at);
    }

    public function test_my_posts_include_all_statuses(): void
    {
        $user = User::factory()->create();
        Post::factory()->for($user)->published()->create();
        Post::factory()->for($user)->status(PostStatus::Draft)->create();
        Post::factory()->published()->create();

        $this->actingWithToken($user)->getJson('/api/v1/profile/posts')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
