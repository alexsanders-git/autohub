<?php

namespace App\Http\Resources;

use App\Models\BodyType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BodyType
 */
class BodyTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_type_id' => $this->vehicle_type_id,
            /** @example Sedan */
            'name' => $this->name,
            /** @example sedan */
            'slug' => $this->slug,
        ];
    }
}
