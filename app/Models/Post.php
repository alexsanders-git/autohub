<?php

namespace App\Models;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use App\Support\Slug;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A classified ad for a vehicle.
 *
 * - title is generated from brand, model and year; slug is "<title>-<id>" and follows the title.
 * - status, published_at, expires_at, sold_at and views_count are not fillable: status changes go through
 *   App\Services\PostStatusService, so the moderation rules apply in the admin panel and the API.
 * - user_id is fillable for the admin panel (an admin picks the author); the API sets it from the
 *   authenticated user and never takes it from the request.
 * - Life cycle (config/posts.php): active posts are archived after expires_at, sold posts stay
 *   reachable by link for a while, deleted posts are removed permanently later (model:prune).
 */
#[Fillable(['user_id', ...Post::CONTENT_ATTRIBUTES])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, MassPrunable, SoftDeletes;

    /**
     * VIN: 17 characters, letters I, O and Q are not allowed.
     * Case-insensitive: the vin mutator stores it uppercase.
     */
    public const VIN_REGEX = '/^[A-HJ-NPR-Z0-9]{17}$/i';

    /**
     * Attributes an author edits; a change sends an active post back to moderation.
     */
    public const CONTENT_ATTRIBUTES = [
        'vehicle_type_id', 'brand_id', 'vehicle_model_id', 'body_type_id',
        'transmission_id', 'fuel_type_id', 'condition_id', 'region_id', 'city_id',
        'description', 'year', 'mileage', 'vin',
        'price', 'currency', 'is_negotiable', 'is_exchange_possible',
        'engine_power', 'engine_volume', 'emission_standard', 'drive_type', 'doors', 'color',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'currency' => 'USD',
        'views_count' => 0,
        'is_negotiable' => false,
        'is_exchange_possible' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'currency' => Currency::class,
            'emission_standard' => EmissionStandard::class,
            'drive_type' => DriveType::class,
            'color' => Color::class,
            'is_negotiable' => 'boolean',
            'is_exchange_possible' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'sold_at' => 'datetime',
            'year' => 'integer',
            'mileage' => 'integer',
            'price' => 'integer',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (! $post->title || $post->isDirty(['brand_id', 'vehicle_model_id', 'year'])) {
                $post->title = $post->buildTitle();
            }

            // The id is known only after insert; new posts get their slug in "created".
            if ($post->exists && ($post->isDirty('title') || ! $post->slug)) {
                $post->slug = $post->buildSlug();
            }
        });

        static::created(function (Post $post) {
            $post->slug = $post->buildSlug();
            $post->saveQuietly();
        });
    }

    /**
     * Stored uppercase without spaces: "wvw zzz..." -> "WVWZZZ...".
     *
     * @return Attribute<string|null, string|null>
     */
    protected function vin(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => filled($value) ? strtoupper(str_replace(' ', '', $value)) : null,
        );
    }

    /**
     * Posts visible to everyone.
     *
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PostStatus::Active);
    }

    public function isPublished(): bool
    {
        return $this->status === PostStatus::Active;
    }

    /**
     * A sold post is shown by its link (marked as sold) for config('posts.sold_visible_days').
     */
    public function isRecentlySold(): bool
    {
        return $this->status === PostStatus::Sold
            && $this->sold_at !== null
            && $this->sold_at->isAfter(now()->subDays(config('posts.sold_visible_days')));
    }

    /**
     * Whether anyone may open the post page.
     */
    public function isPubliclyVisible(): bool
    {
        return $this->isPublished() || $this->isRecentlySold();
    }

    /**
     * Deleted posts are removed permanently after config('posts.prune_deleted_after_days')
     * (php artisan model:prune, scheduled daily).
     *
     * @return Builder<Post>
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<', now()->subDays(config('posts.prune_deleted_after_days')));
    }

    public function buildTitle(): string
    {
        $brand = Brand::find($this->brand_id)?->name;
        $model = VehicleModel::find($this->vehicle_model_id)?->name;

        return trim(implode(' ', array_filter([$brand, $model, $this->year])));
    }

    public function buildSlug(): string
    {
        return Slug::from($this->title).'-'.$this->getKey();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        // Deleted (anonymized) authors are still shown for deleted posts in the admin panel.
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return BelongsTo<VehicleType, $this>
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<VehicleModel, $this>
     */
    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class);
    }

    /**
     * @return BelongsTo<BodyType, $this>
     */
    public function bodyType(): BelongsTo
    {
        return $this->belongsTo(BodyType::class);
    }

    /**
     * @return BelongsTo<Transmission, $this>
     */
    public function transmission(): BelongsTo
    {
        return $this->belongsTo(Transmission::class);
    }

    /**
     * @return BelongsTo<FuelType, $this>
     */
    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    /**
     * @return BelongsTo<Condition, $this>
     */
    public function condition(): BelongsTo
    {
        return $this->belongsTo(Condition::class);
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
