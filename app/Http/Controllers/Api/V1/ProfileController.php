<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangeEmailRequest;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\DeleteAccountRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Notifications\ConfirmNewEmail;
use App\Notifications\EmailChangeRequested;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\PersonalAccessToken;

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

    /**
     * Update profile
     *
     * Name and phone; send only the fields to change. The email is changed with `PUT /profile/email`.
     */
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->update($request->validated());

        return new UserResource($user);
    }

    /**
     * Change password
     *
     * Requires the current password. Signs out all other devices (their tokens are revoked);
     * the token of this request keeps working.
     */
    public function password(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->validated('password')])->save();

        $current = $user->currentAccessToken();
        $user->tokens()
            ->when($current instanceof PersonalAccessToken, fn ($query) => $query->whereKeyNot($current->getKey()))
            ->delete();

        return response()->json(['message' => 'Password has been changed.']);
    }

    /**
     * Change email
     *
     * Requires the current password. A confirmation link is sent to the new address and a notice
     * to the current one; the profile shows the new address in `pending_email` until it is confirmed
     * (`GET /auth/email/change/{id}/{hash}`). The current address keeps working until then.
     * A repeated request replaces the pending address.
     */
    public function email(ChangeEmailRequest $request): JsonResponse
    {
        $user = $request->user();
        $email = $request->validated('email');

        $user->forceFill(['pending_email' => $email])->save();

        Notification::route('mail', $email)->notify(new ConfirmNewEmail($user));
        $user->notify(new EmailChangeRequested($email));

        return response()->json([
            'message' => 'Confirmation link sent to the new email address.',
            'user' => new UserResource($user),
        ], Response::HTTP_ACCEPTED);
    }

    /**
     * Delete account
     *
     * Requires the current password. The account is deleted with all its posts and tokens;
     * the name, email and phone are erased, so the email and phone can be used to register again.
     */
    public function destroy(DeleteAccountRequest $request): Response
    {
        $request->user()->delete();

        return response()->noContent();
    }
}
