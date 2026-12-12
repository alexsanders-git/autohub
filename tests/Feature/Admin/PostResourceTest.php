<?php

namespace Tests\Feature\Admin;

use App\Enums\PostStatus;
use App\Filament\Resources\Brands\Pages\ListBrands;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Pages\ViewPost;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Transmissions\Pages\ManageTransmissions;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\City;
use App\Models\Condition;
use App\Models\Post;
use App\Models\Region;
use App\Models\Transmission;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use App\Services\PostStatusService;
use Database\Seeders\DemoPostSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PostResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);

        $this->car = VehicleType::factory()->create(['name' => 'Car', 'slug' => 'car']);
        $this->toyota = Brand::factory()->create(['name' => 'Toyota']);
        $this->camry = VehicleModel::factory()->for($this->toyota)->for($this->car, 'vehicleType')->create(['name' => 'Camry']);
        $this->sedan = BodyType::factory()->for($this->car)->create(['name' => 'Sedan']);
        $this->region = Region::factory()->create();
        $this->city = City::factory()->for($this->region)->create();
        $this->condition = Condition::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return array_merge([
            'user_id' => User::factory()->create()->id,
            'status' => PostStatus::Active->value,
            'vehicle_type_id' => $this->car->id,
            'brand_id' => $this->toyota->id,
            'vehicle_model_id' => $this->camry->id,
            'body_type_id' => $this->sedan->id,
            'condition_id' => $this->condition->id,
            'region_id' => $this->region->id,
            'city_id' => $this->city->id,
            'year' => 2019,
            'mileage' => 85000,
            'vin' => 'jtd bt4k3 0a1234567',
            'price' => 15500,
            'currency' => 'USD',
        ], $overrides);
    }

    public function test_pages_render(): void
    {
        $post = Post::factory()->published()->create();

        $this->get('/admin/posts')->assertOk()->assertSee($post->title);
        $this->get('/admin/posts/create')->assertOk();
        $this->get("/admin/posts/{$post->id}")->assertOk();
        $this->get("/admin/posts/{$post->id}/edit")->assertOk();
    }

    public function test_regular_user_cannot_open_posts(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/posts')->assertForbidden();
    }

    public function test_admin_creates_post_with_generated_title_slug_and_publication_date(): void
    {
        $data = $this->formData();

        Livewire::test(CreatePost::class)
            ->fillForm($data)
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::firstOrFail();
        $this->assertSame('Toyota Camry 2019', $post->title);
        $this->assertSame('toyota-camry-2019-'.$post->id, $post->slug);
        $this->assertSame($data['user_id'], $post->user_id);
        $this->assertSame(PostStatus::Active, $post->status);
        $this->assertNotNull($post->published_at);
        // Stored uppercase without spaces.
        $this->assertSame('JTDBT4K30A1234567', $post->vin);
    }

    public function test_draft_has_no_publication_date(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->formData(['status' => PostStatus::Draft->value]))
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::firstOrFail();
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);
    }

    public function test_dependent_fields_must_match(): void
    {
        $lexus = Brand::factory()->create();
        $motorcycle = VehicleType::factory()->create();
        $otherCity = City::factory()->create();

        Livewire::test(CreatePost::class)
            ->fillForm($this->formData([
                'vehicle_model_id' => VehicleModel::factory()->for($lexus)->for($this->car, 'vehicleType')->create()->id,
                'body_type_id' => BodyType::factory()->for($motorcycle)->create()->id,
                'city_id' => $otherCity->id,
                'vin' => 'IOQ',
            ]))
            ->call('create')
            ->assertHasFormErrors([
                'vehicle_model_id' => 'in',
                'body_type_id' => 'in',
                'city_id' => 'in',
                'vin' => 'regex',
            ]);

        $this->assertSame(0, Post::count());
    }

    public function test_changing_parent_field_clears_dependent_fields(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->formData())
            ->fillForm(['vehicle_type_id' => VehicleType::factory()->create()->id])
            ->assertSchemaStateSet(['brand_id' => null, 'vehicle_model_id' => null, 'body_type_id' => null])
            ->fillForm(['region_id' => Region::factory()->create()->id])
            ->assertSchemaStateSet(['city_id' => null]);
    }

    public function test_title_and_slug_follow_brand_model_and_year(): void
    {
        $post = Post::factory()->for($this->toyota)->for($this->camry)->for($this->car, 'vehicleType')->published()->create(['year' => 2019]);

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['year' => 2020])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame('Toyota Camry 2020', $post->title);
        $this->assertSame('toyota-camry-2020-'.$post->id, $post->slug);
    }

    public function test_publication_date_is_kept_when_post_is_published_again(): void
    {
        $post = Post::factory()->published()->create();
        $publishedAt = $post->published_at;

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['status' => PostStatus::Archived->value])
            ->call('save')
            ->fillForm(['status' => PostStatus::Active->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame(PostStatus::Active, $post->status);
        $this->assertEquals($publishedAt, $post->published_at);
    }

    public function test_admin_approves_and_rejects_posts(): void
    {
        $pending = Post::factory()->status(PostStatus::Pending)->create();
        $active = Post::factory()->published()->create();

        Livewire::test(ListPosts::class)
            ->assertTableActionVisible('approve', $pending)
            ->assertTableActionHidden('approve', $active)
            ->callTableAction('approve', $pending)
            ->callTableAction('reject', $active);

        $this->assertSame(PostStatus::Active, $pending->refresh()->status);
        $this->assertNotNull($pending->published_at);
        $this->assertSame(PostStatus::Rejected, $active->refresh()->status);

        Livewire::test(ViewPost::class, ['record' => $active->getRouteKey()])
            ->assertActionHidden('reject');
    }

    public function test_navigation_badge_counts_pending_posts(): void
    {
        Post::factory()->count(2)->status(PostStatus::Pending)->create();
        Post::factory()->published()->create();

        $this->assertSame('2', PostResource::getNavigationBadge());
    }

    public function test_posts_can_be_filtered_by_status(): void
    {
        $pending = Post::factory()->status(PostStatus::Pending)->create();
        $active = Post::factory()->published()->create();

        Livewire::test(ListPosts::class)
            ->filterTable('status', [PostStatus::Pending->value])
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$active]);
    }

    public function test_soft_delete_restore_and_force_delete(): void
    {
        $post = Post::factory()->published()->create();

        Livewire::test(ListPosts::class)->callTableAction(DeleteAction::class, $post);
        $this->assertSoftDeleted($post);

        Livewire::test(ListPosts::class)
            ->filterTable(TrashedFilter::class, false)
            ->assertCanSeeTableRecords([$post])
            ->callTableAction(RestoreAction::class, $post);
        $this->assertNotSoftDeleted($post);

        $post->delete();
        Livewire::test(ListPosts::class)
            ->filterTable(TrashedFilter::class, false)
            ->callTableAction(ForceDeleteAction::class, $post);
        $this->assertModelMissing($post);
    }

    public function test_dictionary_used_by_posts_cannot_be_deleted(): void
    {
        $transmission = Transmission::factory()->create();
        $post = Post::factory()->for($this->toyota)->for($this->camry)->for($this->car, 'vehicleType')->create(['transmission_id' => $transmission->id]);
        // Deleted posts still count: they can be restored.
        $post->delete();

        Livewire::test(ManageTransmissions::class)
            ->callTableAction(DeleteAction::class, $transmission)
            ->assertNotified('This transmission is used by posts.');

        Livewire::test(ListBrands::class)
            ->callTableAction(DeleteAction::class, $this->toyota)
            ->assertNotified('This brand is used by posts.');

        $this->assertModelExists($transmission);
        $this->assertModelExists($this->toyota);
    }

    public function test_deleting_user_deletes_their_posts(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->for($author)->create();

        // Soft delete: posts are deleted too and stay listed (with the anonymized author) under "Deleted".
        $author->delete();
        $this->assertSoftDeleted($post);
        $this->get("/admin/posts/{$post->id}")->assertOk()->assertSee('Deleted user');

        // Permanent removal deletes the posts through the foreign key.
        $author->forceDelete();
        $this->assertModelMissing($post);
    }

    public function test_status_service_rules_for_authors(): void
    {
        $author = User::factory()->create();
        $service = app(PostStatusService::class);

        // With pre-moderation an author's publish becomes "pending".
        config(['posts.moderation' => true]);
        $post = Post::factory()->for($author)->status(PostStatus::Draft)->create();
        $service->apply($post, PostStatus::Active, $author);
        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertNull($post->published_at);

        // Without it the post is published right away.
        config(['posts.moderation' => false]);
        $service->apply($post, PostStatus::Active, $author);
        $this->assertSame(PostStatus::Active, $post->status);
        $this->assertNotNull($post->published_at);

        // Authors cannot set moderation statuses or change a rejected post.
        $this->assertThrows(fn () => $service->apply($post, PostStatus::Rejected, $author), ValidationException::class);
        $post->status = PostStatus::Rejected;
        $this->assertThrows(fn () => $service->apply($post, PostStatus::Active, $author), ValidationException::class);
    }

    public function test_demo_seeder_tops_up_posts_by_status(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DemoPostSeeder::class);
        $this->seed(DemoPostSeeder::class);

        $seller = User::where('email', DemoPostSeeder::SELLER_EMAIL)->firstOrFail();
        $this->assertSame(30, $seller->posts()->count());
        $this->assertSame(4, $seller->posts()->where('status', PostStatus::Pending)->count());
    }
}
