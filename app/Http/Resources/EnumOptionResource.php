<?php

namespace App\Http\Resources;

use App\Enums\Currency;
use BackedEnum;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Option of a fixed list (PHP enum): drive type, emission standard, color, currency.
 * Posts store the "value"; "name" is the label to display.
 *
 * @property-read BackedEnum&HasLabel $resource
 */
class EnumOptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** @example front */
            'value' => $this->resource->value,
            /** @example Front-wheel drive */
            'name' => $this->resource->getLabel(),
            /** Currency symbol, only for currencies. */
            'symbol' => $this->when($this->resource instanceof Currency, fn () => $this->resource->symbol()),
        ];
    }
}
