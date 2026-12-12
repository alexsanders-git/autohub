<?php

namespace App\Http\Resources;

use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Region
 */
class RegionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** @example San Andreas */
            'name' => $this->name,
            /** @example san-andreas */
            'slug' => $this->slug,
            /** Present only when the endpoint includes cities. */
            'cities' => CityResource::collection($this->whenLoaded('cities')),
        ];
    }
}
