<?php

namespace App\Models;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A classified ad for a vehicle.
 *
 * title is generated from brand, model and year; slug is "<title>-<id>" and
 * follows the title automatically. status, published_at and views_count are
 * not fillable: they change only through explicit application logic.
 */
#[Fillable([
    'vehicle_type_id', 'brand_id', 'vehicle_model_id', 'body_type_id',
    'transmission_id', 'fuel_type_id', 'condition_id', 'region_id', 'city_id',
    'description', 'year', 'mileage', 'vin',
    'price', 'currency', 'is_negotiable', 'is_exchange_possible',
    'engine_power', 'engine_volume', 'emission_standard', 'drive_type', 'doors', 'color',
])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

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
     * Resolve "{post}" route parameters by id or by slug.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        return $this->newQuery()
            ->where(ctype_digit((string) $value) ? 'id' : 'slug', $value)
            ->first();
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

    public function buildTitle(): string
    {
        $brand = Brand::find($this->brand_id)?->name;
        $model = VehicleModel::find($this->vehicle_model_id)?->name;

        return trim(implode(' ', array_filter([$brand, $model, $this->year])));
    }

    public function buildSlug(): string
    {
        return Str::slug($this->title).'-'.$this->getKey();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
