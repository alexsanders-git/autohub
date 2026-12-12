<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Http\Controllers\Controller;
use App\Http\Resources\DictionaryItemResource;
use App\Http\Resources\EnumOptionResource;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Transmission;
use App\Support\DictionaryCache;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

#[Group('Vehicles', weight: 6)]
class SpecificationController extends Controller
{
    /**
     * List vehicle specifications
     *
     * All short lists for the post form and search filters in one response.
     *
     * - `transmissions`, `fuel_types`, `conditions` are managed in the admin panel (display order as set there).
     *   Posts store their `id`.
     * - `drive_types`, `emission_standards`, `colors`, `currencies` are fixed lists. Posts store their `value`.
     *
     * @unauthenticated
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'transmissions' => DictionaryItemResource::collection($this->ordered(Transmission::class, 'transmissions')),
                'fuel_types' => DictionaryItemResource::collection($this->ordered(FuelType::class, 'fuel-types')),
                'conditions' => DictionaryItemResource::collection($this->ordered(Condition::class, 'conditions')),
                'drive_types' => EnumOptionResource::collection(DriveType::cases()),
                'emission_standards' => EnumOptionResource::collection(EmissionStandard::cases()),
                'colors' => EnumOptionResource::collection(Color::cases()),
                'currencies' => EnumOptionResource::collection(Currency::cases()),
            ],
        ]);
    }

    /**
     * @template TModel of Transmission|FuelType|Condition
     *
     * @param  class-string<TModel>  $modelClass
     * @return Collection<int, TModel>
     */
    private function ordered(string $modelClass, string $key): Collection
    {
        return DictionaryCache::models(
            $modelClass::apiCacheGroup(),
            $key,
            $modelClass,
            fn () => $modelClass::query()->orderBy('sort_order')->orderBy('name')->get(),
        );
    }
}
