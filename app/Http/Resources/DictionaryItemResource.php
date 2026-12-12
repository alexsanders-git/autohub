<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Generic dictionary item: vehicle type, body type, brand, model, transmission,
 * fuel type, condition, region or city.
 */
class DictionaryItemResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, slug: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
        ];
    }
}
