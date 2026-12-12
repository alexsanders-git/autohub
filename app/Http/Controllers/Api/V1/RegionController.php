<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Http\Resources\RegionResource;
use App\Models\Region;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Read-only location dictionaries. Regions and cities are managed in the admin panel.
 */
#[Group('Locations', weight: 5)]
class RegionController extends Controller
{
    /**
     * List regions with cities
     *
     * All regions in display order (as set in the admin panel), each with its cities sorted by name.
     * The whole list is small, so the frontend can load it once and filter cities by the selected region.
     *
     * @unauthenticated
     */
    public function index(): AnonymousResourceCollection
    {
        return RegionResource::collection(Region::withCitiesForApi());
    }

    /**
     * List cities of a region
     *
     * Cities of one region, sorted by name. The region is identified by its slug.
     *
     * @unauthenticated
     */
    public function cities(Request $request, Region $region): AnonymousResourceCollection
    {
        $request->validate([
            /**
             * Filter cities whose name contains this text.
             *
             * @example los
             */
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $cities = $region->cities()
            ->when($request->filled('search'), fn ($query) => $query->whereLike('name', '%'.$request->string('search').'%'))
            ->orderBy('name')
            ->get();

        return CityResource::collection($cities);
    }
}
