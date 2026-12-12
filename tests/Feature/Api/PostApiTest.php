<?php

namespace Tests\Feature\Api;

use App\Enums\PostStatus;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\City;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Post;
use App\Models\Region;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use App\Notifications\PostExpired;
use App\Services\PostStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    private VehicleType $car;

    private Brand $toyota;

    private VehicleModel $camry;

    private BodyType $sedan;

    private Region $region;

    private City $city;

    private Condition $condition;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.stores.array.serialize' => true, 'posts.moderation' => false]);
        Cache::purge('array');

        $this->car = VehicleType::factory()->create(['name' => 'Car', 'slug' => 'car']);
        $this->toyota = Brand::factory()->create(['name' => 'Toyota', 'slug' => 'toyota']);
        $this->camry = VehicleModel::factory()->for($this->toyota)->for($this->car, 'vehicleType')->create(['name' => 'Camry', 'slug' => 'camry']);
        $this->sedan = BodyType::factory()->for($this->car)->create(['name' => 'Sedan', 'slug' => 'sedan']);
        $this->region = Region::factory()->create(['slug' => 'san-andreas']);
        $this->city = City::factory()->for($this->region)->create(['slug' => 'los-santos']);
        $this->condition = Condition::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_type_id' => $this->car->id,
            'brand_id' => $this->toyota->id,
            'vehicle_model_id' => $this->camry->id,
            'body_type_id' => $this->sedan->id,
            'condition_id' => $this->condition->id,
            'region_id' => $this->region->id,
            'city_id' => $this->city->id,
            'year' => 2019,
            'mileage' => 85000,
            'vin' => 'jtdbt4k30a 1234567',
            'price' => 15500,
            'drive_type' => 'front',
            'color' => 'black',
        ], $overrides);
    }

    private function camryPost(array $attributes = []): Post
    {
        return Post::factory()
            ->for($this->toyota)->for($this->camry)->for($this->car, 'vehicleType')
            ->for($this->region)->for($this->city)
            ->published()
            ->create(array_merge(['body_type_id' => $this->sedan->id], $attributes));
    }

    public function test_search_returns_only_published_posts(): void
    {
        $active = $this->camryPost();
        Post::factory()->status(PostStatus::Draft)->create();
        Post::factory()->status(PostStatus::Pending)->create();
        $this->camryPost()->delete();

        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.city.slug', 'los-santos')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonStructure(['data' => [['id', 'slug', 'title', 'price', 'currency', 'year', 'mileage', 'city', 'region']], 'links', 'meta']);
    }

    public function test_search_filters(): void
    {
        $camry = $this->camryPost(['year' => 2019, 'price' => 15000, 'mileage' => 80000]);
        $civic = VehicleModel::factory()->for(Brand::factory())->for(VehicleType::factory(), 'vehicleType')->create();
        $otherCity = City::factory()->create();
        $otherBrand = Post::factory()->for($civic)->published()->create([
            'brand_id' => $civic->brand_id, 'vehicle_type_id' => $civic->vehicle_type_id,
            'body_type_id' => null, 'city_id' => $otherCity->id, 'region_id' => $otherCity->region_id,
            'year' => 2010, 'price' => 5000,
        ]);

        $ids = fn (string $query) => collect($this->getJson('/api/v1/posts?'.$query)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$camry->id], $ids('brand=toyota&model=camry'));
        $this->assertSame([$camry->id], $ids('vehicle_type=car&body_type=sedan'));
        $this->assertSame([$camry->id], $ids('region=san-andreas&city=los-santos'));
        $this->assertSame([$camry->id], $ids('year_from=2015&price_to=20000'));
        $this->assertSame([$otherBrand->id], $ids('price_to=6000'));
        $this->assertSame([$camry->id], $ids('q=camry 2019'));
        $this->assertSame([], $ids('brand=toyota&model=unknown'));
        $this->assertSame([$otherBrand->id, $camry->id], $ids('sort=price_asc'));
    }

    public function test_multi_value_filters_accept_lists_and_commas(): void
    {
        $petrol = FuelType::factory()->create(['slug' => 'petrol']);
        $diesel = FuelType::factory()->create(['slug' => 'diesel']);
        $a = $this->camryPost(['fuel_type_id' => $petrol->id, 'color' => 'black']);
        $b = $this->camryPost(['fuel_type_id' => $diesel->id, 'color' => 'white']);
        $this->camryPost(['fuel_type_id' => null, 'color' => 'white']);

        $this->getJson('/api/v1/posts?fuel_type=petrol,diesel')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/posts?fuel_type[]=diesel')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $b->id);
        $this->getJson('/api/v1/posts?color=black')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a->id);
        // Empty filters from a search form are ignored.
        $this->getJson('/api/v1/posts?fuel_type=&color=&brand=&price_from=')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_search_validation(): void
    {
        $this->getJson('/api/v1/posts?brand=lada&fuel_type=coal&sort=random&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['brand', 'fuel_type.0', 'sort', 'per_page']);

        $this->getJson('/api/v1/posts?model=camry&city=los-santos&body_type=sedan')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['brand', 'region', 'vehicle_type']);
    }

    public function test_guest_sees_published_post_and_views_are_counted_once(): void
    {
        $post = $this->camryPost();

        $this->getJson("/api/v1/posts/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Toyota Camry '.$post->year)
            ->assertJsonPath('data.model.slug', 'camry')
            ->assertJsonPath('data.drive_type.value', $post->drive_type->value)
            // Contacts are requested separately.
            ->assertJsonMissingPath('data.seller.phone')
            ->assertJsonMissingPath('data.vin')
            ->assertJsonMissingPath('data.expires_at')
            ->assertJsonPath('data.has_vin', $post->vin !== null)
            ->assertJsonPath('data.is_owner', false)
            ->assertJsonPath('data.views_count', 1);

        $this->getJson("/api/v1/posts/{$post->slug}")->assertJsonPath('data.views_count', 1);

        // The author's own views are not counted.
        Sanctum::actingAs($post->user);
        $this->getJson("/api/v1/posts/{$post->slug}")
            ->assertJsonPath('data.is_owner', true)
            ->assertJsonPath('data.views_count', 1);
    }

    public function test_unpublished_post_is_visible_only_to_its_author(): void
    {
        $draft = Post::factory()->status(PostStatus::Draft)->create();

        $this->getJson("/api/v1/posts/{$draft->slug}")->assertNotFound();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/posts/{$draft->slug}")->assertNotFound();

        Sanctum::actingAs($draft->user);
        $this->getJson("/api/v1/posts/{$draft->slug}")->assertOk()->assertJsonPath('data.status', 'draft');
    }

    public function test_verified_user_creates_post(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/posts', $this->payload(['user_id' => 999, 'views_count' => 100]))
            ->assertCreated()
            ->assertJsonPath('data.title', 'Toyota Camry 2019')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.vin', 'JTDBT4K30A1234567')
            ->assertJsonPath('data.views_count', 0)
            ->assertJsonPath('data.is_owner', true);

        $post = Post::findOrFail($response->json('data.id'));
        $this->assertSame($user->id, $post->user_id);
        $this->assertSame('toyota-camry-2019-'.$post->id, $post->slug);
        $this->assertNotNull($post->published_at);
    }

    public function test_post_goes_to_moderation_when_enabled(): void
    {
        config(['posts.moderation' => true]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/posts', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.published_at', null);
    }

    public function test_create_requires_verified_email_and_authentication(): void
    {
        $this->postJson('/api/v1/posts', $this->payload())->assertUnauthorized();

        Sanctum::actingAs(User::factory()->unverified()->create());
        $this->postJson('/api/v1/posts', $this->payload())->assertForbidden();

        $this->assertSame(0, Post::count());
    }

    public function test_create_validates_dependent_fields_and_status(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/posts', $this->payload([
            'vehicle_model_id' => VehicleModel::factory()->for($this->car, 'vehicleType')->create()->id,
            'body_type_id' => BodyType::factory()->create()->id,
            'city_id' => City::factory()->create()->id,
            'vin' => 'IOQ',
            'status' => 'rejected',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_model_id', 'body_type_id', 'city_id', 'vin', 'status'])
            ->assertJsonPath('errors.vehicle_model_id.0', 'The model does not belong to the selected brand and vehicle type.');
    }

    public function test_author_updates_only_sent_fields(): void
    {
        $post = $this->camryPost(['year' => 2019, 'price' => 15000]);
        Sanctum::actingAs($post->user);

        $this->patchJson("/api/v1/posts/{$post->id}", ['year' => 2020, 'status' => 'sold'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Toyota Camry 2020')
            ->assertJsonPath('data.slug', 'toyota-camry-2020-'.$post->id)
            ->assertJsonPath('data.price', 15000)
            ->assertJsonPath('data.status', 'sold');

        // Changing the region alone leaves the old city, which does not belong to it.
        $this->patchJson("/api/v1/posts/{$post->id}", ['region_id' => Region::factory()->create()->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['city_id']);
    }

    public function test_only_author_can_update_and_delete(): void
    {
        $post = $this->camryPost();
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson("/api/v1/posts/{$post->id}", ['price' => 1])->assertForbidden();
        $this->deleteJson("/api/v1/posts/{$post->id}")->assertForbidden();

        Sanctum::actingAs($post->user);
        $this->deleteJson("/api/v1/posts/{$post->id}")->assertNoContent();
        $this->assertSoftDeleted($post);
        $this->getJson("/api/v1/posts/{$post->slug}")->assertNotFound();
    }

    public function test_author_cannot_change_status_of_rejected_post(): void
    {
        $post = Post::factory()->status(PostStatus::Rejected)->create();
        Sanctum::actingAs($post->user);

        $this->patchJson("/api/v1/posts/{$post->id}", ['status' => 'active'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(PostStatus::Rejected, $post->refresh()->status);
    }

    public function test_my_posts_lists_all_statuses_of_the_author(): void
    {
        $author = User::factory()->create();
        Post::factory()->for($author)->status(PostStatus::Draft)->create();
        Post::factory()->for($author)->published()->create();
        Post::factory()->for($author)->published()->create()->delete();
        Post::factory()->published()->create();

        $this->getJson('/api/v1/profile/posts')->assertUnauthorized();

        Sanctum::actingAs($author);
        $this->getJson('/api/v1/profile/posts')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/profile/posts?status=draft')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'draft');
    }

    public function test_phone_and_vin_are_requested_separately(): void
    {
        $post = $this->camryPost(['vin' => 'JTDBT4K30A1234567']);
        $draft = Post::factory()->status(PostStatus::Draft)->create();

        $this->getJson("/api/v1/posts/{$post->slug}/phone")->assertOk()->assertJsonPath('data.phone', $post->user->phone);
        $this->getJson("/api/v1/posts/{$post->slug}/vin")->assertOk()->assertJsonPath('data.vin', 'JTDBT4K30A1234567');
        $this->getJson("/api/v1/posts/{$draft->slug}/phone")->assertNotFound();

        // The author sees the VIN and expiry date in the post itself (edit form).
        Sanctum::actingAs($post->user);
        $this->getJson("/api/v1/posts/{$post->slug}")
            ->assertJsonPath('data.vin', 'JTDBT4K30A1234567')
            ->assertJsonPath('data.expires_at', $post->expires_at->toIso8601String());
    }

    public function test_contacts_are_rate_limited(): void
    {
        $post = $this->camryPost();

        for ($i = 0; $i < 20; $i++) {
            $this->getJson("/api/v1/posts/{$post->slug}/phone")->assertOk();
        }

        $this->getJson("/api/v1/posts/{$post->slug}/vin")->assertTooManyRequests();
    }

    public function test_sold_post_is_shown_for_a_while_then_gone(): void
    {
        $post = $this->camryPost();
        $similar = $this->camryPost();
        Sanctum::actingAs($post->user);
        $this->patchJson("/api/v1/posts/{$post->id}", ['status' => 'sold'])->assertOk()->assertJsonPath('data.status', 'sold');
        $this->app['auth']->forgetGuards();

        $this->getJson("/api/v1/posts/{$post->slug}")->assertOk()->assertJsonPath('data.status', 'sold');
        $this->getJson("/api/v1/posts/{$post->slug}/phone")->assertNotFound();
        $this->getJson('/api/v1/posts')->assertJsonCount(1, 'data');

        $this->travel(config('posts.sold_visible_days') + 1)->days();

        $this->getJson("/api/v1/posts/{$post->slug}")->assertGone();
        $this->getJson("/api/v1/posts/{$post->slug}/similar")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $similar->id);
    }

    public function test_similar_posts_prefer_same_model_and_region(): void
    {
        $post = $this->camryPost();
        $corolla = VehicleModel::factory()->for($this->toyota)->for($this->car, 'vehicleType')->create();
        $otherModel = $this->camryPost(['vehicle_model_id' => $corolla->id]);
        $otherCity = City::factory()->create();
        $otherRegion = $this->camryPost(['region_id' => $otherCity->region_id, 'city_id' => $otherCity->id]);
        $sameModelAndRegion = $this->camryPost();
        Post::factory()->status(PostStatus::Draft)->create(['brand_id' => $this->toyota->id]);

        $ids = collect($this->getJson("/api/v1/posts/{$post->slug}/similar")->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$sameModelAndRegion->id, $otherRegion->id, $otherModel->id], $ids);
    }

    public function test_editing_active_post_sends_it_back_to_moderation(): void
    {
        config(['posts.moderation' => true]);
        $post = $this->camryPost(['price' => 15000]);
        Sanctum::actingAs($post->user);

        // A status change alone is not an edit.
        $this->patchJson("/api/v1/posts/{$post->id}", ['status' => 'active', 'price' => 15000])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->patchJson("/api/v1/posts/{$post->id}", ['price' => 14000])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        // Without moderation the post stays active.
        config(['posts.moderation' => false]);
        $other = $this->camryPost();
        Sanctum::actingAs($other->user);
        $this->patchJson("/api/v1/posts/{$other->id}", ['price' => 14000])->assertJsonPath('data.status', 'active');
    }

    public function test_author_renews_posts(): void
    {
        $active = $this->camryPost();
        Sanctum::actingAs($active->user);

        $this->travel(10)->days();
        $this->postJson("/api/v1/posts/{$active->id}/renew")
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.expires_at', now()->addDays(config('posts.active_days'))->toIso8601String());

        $archived = Post::factory()->for($active->user)->status(PostStatus::Archived)->create();
        $this->postJson("/api/v1/posts/{$archived->id}/renew")->assertOk()->assertJsonPath('data.status', 'active');

        $draft = Post::factory()->for($active->user)->status(PostStatus::Draft)->create();
        $this->postJson("/api/v1/posts/{$draft->id}/renew")->assertUnprocessable();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/posts/{$active->id}/renew")->assertForbidden();
    }

    public function test_expired_posts_are_archived_and_authors_notified(): void
    {
        Notification::fake();
        $expired = $this->camryPost();
        $fresh = $this->camryPost();
        $expired->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->artisan('posts:archive-expired')->assertSuccessful();

        $this->assertSame(PostStatus::Archived, $expired->refresh()->status);
        $this->assertSame(PostStatus::Active, $fresh->refresh()->status);
        Notification::assertSentTo($expired->user, PostExpired::class);
        Notification::assertNotSentTo($fresh->user, PostExpired::class);
    }

    public function test_deleted_posts_are_pruned_after_retention_period(): void
    {
        $old = $this->camryPost();
        $recent = $this->camryPost();
        $old->delete();
        $old->forceFill(['deleted_at' => now()->subDays(config('posts.prune_deleted_after_days') + 1)])->saveQuietly();
        $recent->delete();

        $this->artisan('model:prune', ['--model' => [Post::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertSoftDeleted($recent);
    }

    public function test_sold_date_follows_status(): void
    {
        $post = $this->camryPost();
        $service = app(PostStatusService::class);

        $service->apply($post, PostStatus::Sold, $post->user);
        $this->assertNotNull($post->sold_at);

        $service->apply($post, PostStatus::Active, $post->user);
        $this->assertNull($post->sold_at);
    }
}
