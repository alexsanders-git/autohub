<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full post: the post page and the edit form.
 *
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user('sanctum');
        // The author (and admins) see the private fields, e.g. for the edit form.
        $canManage = $viewer !== null && $viewer->can('update', $this->resource);

        return [
            'id' => $this->id,
            /** @example toyota-camry-2019-15 */
            'slug' => $this->slug,
            /** @example Toyota Camry 2019 */
            'title' => $this->title,
            /**
             * draft, pending, active, rejected, sold or archived.
             *
             * @example active
             */
            'status' => $this->status->value,
            /** @example Active */
            'status_label' => $this->status->getLabel(),
            'description' => $this->description,

            'vehicle_type' => new VehicleTypeResource($this->vehicleType),
            'brand' => new BrandResource($this->brand),
            'model' => new VehicleModelResource($this->vehicleModel),
            'body_type' => $this->bodyType ? new BodyTypeResource($this->bodyType) : null,
            'condition' => new DictionaryItemResource($this->condition),
            /** @example 2019 */
            'year' => $this->year,
            /**
             * Kilometres.
             *
             * @example 85000
             */
            'mileage' => $this->mileage,
            /** Whether the post has a VIN: show a "Show VIN" button that calls `GET /posts/{slug}/vin`. */
            'has_vin' => $this->vin !== null,
            /** Only for the author; others request it with `GET /posts/{slug}/vin`. */
            'vin' => $this->when($canManage, fn () => $this->vin),

            'transmission' => $this->transmission ? new DictionaryItemResource($this->transmission) : null,
            'fuel_type' => $this->fuelType ? new DictionaryItemResource($this->fuelType) : null,
            'drive_type' => $this->drive_type ? new EnumOptionResource($this->drive_type) : null,
            /** Horsepower. */
            'engine_power' => $this->engine_power,
            /** Cubic centimetres. */
            'engine_volume' => $this->engine_volume,
            'emission_standard' => $this->emission_standard ? new EnumOptionResource($this->emission_standard) : null,
            'doors' => $this->doors,
            'color' => $this->color ? new EnumOptionResource($this->color) : null,

            /** @example 15500 */
            'price' => $this->price,
            /** @example USD */
            'currency' => $this->currency->value,
            /** @example $ */
            'currency_symbol' => $this->currency->symbol(),
            'is_negotiable' => $this->is_negotiable,
            'is_exchange_possible' => $this->is_exchange_possible,

            'region' => new RegionResource($this->region),
            'city' => new CityResource($this->city),

            'seller' => [
                'id' => $this->user->id,
                /** @example Ivan */
                'first_name' => $this->user->first_name,
                /** Registration date. */
                'member_since' => $this->user->created_at?->toIso8601String(),
            ],
            /** Whether the current user (by bearer token) is the author of the post. */
            'is_owner' => $viewer !== null && $viewer->id === $this->user_id,

            'views_count' => $this->views_count,
            /** First publication date; null for posts that have never been published. */
            'published_at' => $this->published_at?->toIso8601String(),
            /** Only for the author: an active post is archived after this date unless renewed. */
            'expires_at' => $this->when($canManage, fn () => $this->expires_at?->toIso8601String()),
            /** When the post was marked as sold. */
            'sold_at' => $this->sold_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
