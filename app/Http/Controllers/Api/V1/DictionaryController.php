<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Http\Controllers\Controller;
use App\Http\Resources\DictionaryItemResource;
use App\Models\Brand;
use App\Models\Condition;
use App\Models\FuelType;
use App\Models\Region;
use App\Models\Transmission;
use App\Models\VehicleType;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Lists for the post form selects. All endpoints are public.
 */
#[Group('Dictionaries', weight: 6)]
class DictionaryController extends Controller
{
    /**
     * Vehicle types
     *
     * @unauthenticated
     */
    public function vehicleTypes(): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection(VehicleType::orderBy('sort_order')->get());
    }

    /**
     * Body types of a vehicle type
     *
     * @unauthenticated
     */
    public function bodyTypes(VehicleType $vehicleType): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection($vehicleType->bodyTypes()->orderBy('sort_order')->get());
    }

    /**
     * Brands
     *
     * Pass `vehicle_type_id` to get only brands that have models of that vehicle type.
     *
     * @unauthenticated
     */
    public function brands(Request $request): AnonymousResourceCollection
    {
        $request->validate(['vehicle_type_id' => ['nullable', 'integer']]);

        $brands = Brand::query()
            ->when($request->integer('vehicle_type_id'), fn ($query, $typeId) => $query->whereHas(
                'vehicleModels',
                fn ($models) => $models->where('vehicle_type_id', $typeId),
            ))
            ->orderBy('name')
            ->get();

        return DictionaryItemResource::collection($brands);
    }

    /**
     * Models of a brand
     *
     * Pass `vehicle_type_id` to get only models of that vehicle type.
     *
     * @unauthenticated
     */
    public function models(Request $request, Brand $brand): AnonymousResourceCollection
    {
        $request->validate(['vehicle_type_id' => ['nullable', 'integer']]);

        $models = $brand->vehicleModels()
            ->when($request->integer('vehicle_type_id'), fn ($query, $typeId) => $query->where('vehicle_type_id', $typeId))
            ->orderBy('name')
            ->get();

        return DictionaryItemResource::collection($models);
    }

    /**
     * Transmissions
     *
     * @unauthenticated
     */
    public function transmissions(): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection(Transmission::orderBy('sort_order')->get());
    }

    /**
     * Fuel types
     *
     * @unauthenticated
     */
    public function fuelTypes(): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection(FuelType::orderBy('sort_order')->get());
    }

    /**
     * Conditions
     *
     * @unauthenticated
     */
    public function conditions(): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection(Condition::orderBy('sort_order')->get());
    }

    /**
     * Regions
     *
     * @unauthenticated
     */
    public function regions(): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection(Region::orderBy('sort_order')->get());
    }

    /**
     * Cities of a region
     *
     * @unauthenticated
     */
    public function cities(Region $region): AnonymousResourceCollection
    {
        return DictionaryItemResource::collection($region->cities()->orderBy('name')->get());
    }

    /**
     * Fixed attribute values
     *
     * Values for drive type, emission standard, color and currency (`value` is sent to the API, `label` is for display).
     *
     * @unauthenticated
     *
     * @return array{data: array{drive_types: list<array{value: string, label: string}>, emission_standards: list<array{value: string, label: string}>, colors: list<array{value: string, label: string}>, currencies: list<array{value: string, label: string}>}}
     */
    public function attributes(): array
    {
        $options = fn (string $enum) => array_map(
            fn ($case) => ['value' => $case->value, 'label' => $case->label()],
            $enum::cases(),
        );

        return [
            'data' => [
                'drive_types' => $options(DriveType::class),
                'emission_standards' => $options(EmissionStandard::class),
                'colors' => $options(Color::class),
                'currencies' => $options(Currency::class),
            ],
        ];
    }
}
