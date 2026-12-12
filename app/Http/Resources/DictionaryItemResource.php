<?php

namespace App\Http\Resources;

use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Transmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Item of a simple dictionary table (transmission, fuel type, condition).
 * Posts store its id; the slug is used in URLs and search filters.
 *
 * @property-read Transmission|FuelType|Condition $resource
 */
class DictionaryItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            /** @example Automatic */
            'name' => $this->resource->name,
            /** @example automatic */
            'slug' => $this->resource->slug,
        ];
    }
}
