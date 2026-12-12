<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;

#[Group('Profile', weight: 4)]
class ProfileController extends Controller
{
    /**
     * Get profile
     *
     * Returns the profile of the authenticated user.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
