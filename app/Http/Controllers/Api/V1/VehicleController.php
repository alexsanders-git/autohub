<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BodyTypeResource;
use App\Http\Resources\BrandResource;
use App\Http\Resources\VehicleModelResource;
use App\Http\Resources\VehicleTypeResource;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use App\Support\DictionaryCache;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Read-only vehicle dictionaries, managed in the admin panel.
 * The post form loads them step by step: vehicle type -> body types and brands -> models.
 */
#[Group('Vehicles', weight: 6)]
class VehicleController extends Controller
{
    /**
     * List vehicle types
     *
     * All vehicle types (car, truck, motorcycle) in display order, as set in the admin panel.
     *
     * @unauthenticated
     */
    public function types(): AnonymousResourceCollection
    {
        $types = DictionaryCache::models(VehicleType::API_CACHE_GROUP, 'types', VehicleType::class, fn () => VehicleType::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get());

        return VehicleTypeResource::collection($types);
    }

    /**
     * List body types of a vehicle type
     *
     * Body types of the vehicle type given by its slug (e.g. sedan, SUV for cars),
     * in display order as set in the admin panel.
     *
     * @unauthenticated
     */
    public function bodyTypes(VehicleType $vehicleType): AnonymousResourceCollection
    {
        $bodyTypes = DictionaryCache::models(
            VehicleType::API_CACHE_GROUP,
            'body-types.'.$vehicleType->id,
            BodyType::class,
            fn () => $vehicleType->bodyTypes()->orderBy('sort_order')->orderBy('name')->get(),
        );

        return BodyTypeResource::collection($bodyTypes);
    }

    /**
     * List brands
     *
     * Brands sorted by name. With `vehicle_type`, only brands that have models of that type
     * (e.g. motorcycle brands).
     *
     * @unauthenticated
     */
    public function brands(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            /**
             * Vehicle type slug.
             *
             * @example car
             */
            'vehicle_type' => ['sometimes', 'nullable', 'string', Rule::exists('vehicle_types', 'slug')],
        ]);

        $type = $request->string('vehicle_type')->toString();

        $brands = DictionaryCache::models(VehicleType::API_CACHE_GROUP, 'brands.'.($type ?: 'all'), Brand::class, fn () => Brand::query()
            ->when($type !== '', fn ($query) => $query->whereHas(
                'models.vehicleType',
                fn ($query) => $query->where('slug', $type),
            ))
            ->orderBy('name')
            ->get());

        return BrandResource::collection($brands);
    }

    /**
     * List models of a brand
     *
     * Models of the brand given by its slug, sorted by name. With `vehicle_type`,
     * only models of that type (e.g. BMW motorcycles).
     *
     * @unauthenticated
     */
    public function models(Request $request, Brand $brand): AnonymousResourceCollection
    {
        $request->validate([
            /**
             * Vehicle type slug.
             *
             * @example car
             */
            'vehicle_type' => ['sometimes', 'nullable', 'string', Rule::exists('vehicle_types', 'slug')],
        ]);

        $type = $request->string('vehicle_type')->toString();

        $models = DictionaryCache::models(
            VehicleType::API_CACHE_GROUP,
            'models.'.$brand->id.'.'.($type ?: 'all'),
            VehicleModel::class,
            fn () => $brand->models()
                ->when($type !== '', fn ($query) => $query->whereHas(
                    'vehicleType',
                    fn ($query) => $query->where('slug', $type),
                ))
                ->orderBy('name')
                ->get(),
        );

        return VehicleModelResource::collection($models);
    }
}
