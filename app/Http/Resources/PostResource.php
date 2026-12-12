<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Used in public URLs; changes automatically when the title changes. */
            'slug' => $this->slug,
            /** Generated from brand, model and year. */
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,

            'vehicle_type' => DictionaryItemResource::make($this->whenLoaded('vehicleType')),
            'brand' => DictionaryItemResource::make($this->whenLoaded('brand')),
            'model' => DictionaryItemResource::make($this->whenLoaded('vehicleModel')),
            'body_type' => DictionaryItemResource::make($this->whenLoaded('bodyType')),
            'transmission' => DictionaryItemResource::make($this->whenLoaded('transmission')),
            'fuel_type' => DictionaryItemResource::make($this->whenLoaded('fuelType')),
            'condition' => DictionaryItemResource::make($this->whenLoaded('condition')),
            'region' => DictionaryItemResource::make($this->whenLoaded('region')),
            'city' => DictionaryItemResource::make($this->whenLoaded('city')),

            'year' => $this->year,
            /** Kilometres. */
            'mileage' => $this->mileage,
            'vin' => $this->vin,

            /** Whole currency units. */
            'price' => $this->price,
            'currency' => $this->currency->value,
            'is_negotiable' => $this->is_negotiable,
            'is_exchange_possible' => $this->is_exchange_possible,

            /** Horsepower. */
            'engine_power' => $this->engine_power,
            /** Cubic centimetres. */
            'engine_volume' => $this->engine_volume,
            'emission_standard' => $this->emission_standard?->value,
            'drive_type' => $this->drive_type?->value,
            'doors' => $this->doors,
            'color' => $this->color?->value,

            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),

            /** Contact details of the author. */
            'seller' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'first_name' => $this->user->first_name,
                'phone' => $this->user->phone,
            ]),
        ];
    }
}
