<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Post card in lists (search results, "My posts").
 *
 * @mixin Post
 */
class PostSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /**
             * For the post URL: `GET /posts/{slug}`.
             *
             * @example toyota-camry-2019-15
             */
            'slug' => $this->slug,
            /** @example Toyota Camry 2019 */
            'title' => $this->title,
            /**
             * Always `active` in the public search; any status in "My posts".
             *
             * @example active
             */
            'status' => $this->status->value,
            /** @example 15500 */
            'price' => $this->price,
            /** @example USD */
            'currency' => $this->currency->value,
            /** @example $ */
            'currency_symbol' => $this->currency->symbol(),
            'is_negotiable' => $this->is_negotiable,
            /** @example 2019 */
            'year' => $this->year,
            /** @example 85000 */
            'mileage' => $this->mileage,
            'engine_volume' => $this->engine_volume,
            'transmission' => $this->transmission ? new DictionaryItemResource($this->transmission) : null,
            'fuel_type' => $this->fuelType ? new DictionaryItemResource($this->fuelType) : null,
            'city' => new CityResource($this->city),
            'region' => new RegionResource($this->region),
            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            /** For "My posts": an active post is archived after this date unless renewed. */
            'expires_at' => $this->expires_at?->toIso8601String(),
            'sold_at' => $this->sold_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
