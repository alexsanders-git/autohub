<?php

namespace App\Http\Resources;

use App\Models\VehicleModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VehicleModel
 */
class VehicleModelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand_id' => $this->brand_id,
            'vehicle_type_id' => $this->vehicle_type_id,
            /** @example Camry */
            'name' => $this->name,
            /** @example camry */
            'slug' => $this->slug,
        ];
    }
}
