<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\City;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Post;
use App\Models\Region;
use App\Models\Transmission;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Public post search: published posts filtered by the validated SearchPostsRequest data.
 * Slugs are resolved to ids first, so the posts query uses only indexed foreign keys.
 */
class PostSearch
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Post>
     */
    public function query(array $filters): Builder
    {
        $query = Post::query()->published();

        $typeId = $this->idBySlug(VehicleType::class, $filters['vehicle_type'] ?? null);
        $brandId = $this->idBySlug(Brand::class, $filters['brand'] ?? null);
        $regionId = $this->idBySlug(Region::class, $filters['region'] ?? null);

        $query
            ->when($typeId, fn (Builder $q) => $q->where('vehicle_type_id', $typeId))
            ->when($brandId, fn (Builder $q) => $q->where('brand_id', $brandId))
            ->when($regionId, fn (Builder $q) => $q->where('region_id', $regionId));

        // Model, body type and city slugs are unique only within their parent.
        if ($brandId && filled($filters['model'] ?? null)) {
            $query->whereIn('vehicle_model_id', Brand::find($brandId)->models()->where('slug', $filters['model'])->select('id'));
        }

        if ($typeId && ! empty($filters['body_type'])) {
            $query->whereIn('body_type_id', VehicleType::find($typeId)->bodyTypes()->whereIn('slug', $filters['body_type'])->select('id'));
        }

        if ($regionId && filled($filters['city'] ?? null)) {
            $query->whereIn('city_id', City::where('region_id', $regionId)->where('slug', $filters['city'])->select('id'));
        }

        foreach (['transmission' => Transmission::class, 'fuel_type' => FuelType::class, 'condition' => Condition::class] as $key => $model) {
            if (! empty($filters[$key])) {
                $query->whereIn($key.'_id', $model::whereIn('slug', $filters[$key])->select('id'));
            }
        }

        foreach (['drive_type', 'color'] as $key) {
            if (! empty($filters[$key])) {
                $query->whereIn($key, $filters[$key]);
            }
        }

        foreach (['year', 'price', 'mileage'] as $column) {
            if (isset($filters[$column.'_from'])) {
                $query->where($column, '>=', $filters[$column.'_from']);
            }
            if (isset($filters[$column.'_to'])) {
                $query->where($column, '<=', $filters[$column.'_to']);
            }
        }

        if (! empty($filters['exchange'])) {
            $query->where('is_exchange_possible', true);
        }

        if (filled($filters['q'] ?? null)) {
            $words = preg_split('/\s+/', trim($filters['q']));

            // Every word must be in the title: "camry 2019" finds "Toyota Camry 2019".
            foreach ($words as $word) {
                $query->where('title', 'like', '%'.addcslashes($word, '%_\\').'%');
            }
        }

        $this->sort($query, $filters['sort'] ?? 'newest');

        return $query;
    }

    /**
     * @param  Builder<Post>  $query
     */
    private function sort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'year_desc' => $query->orderByDesc('year'),
            'year_asc' => $query->orderBy('year'),
            'mileage_asc' => $query->orderBy('mileage'),
            default => $query->orderByDesc('published_at'),
        };

        // Stable pagination when values are equal.
        $query->orderByDesc('id');
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function idBySlug(string $model, ?string $slug): ?int
    {
        return filled($slug) ? $model::where('slug', $slug)->value('id') : null;
    }
}
