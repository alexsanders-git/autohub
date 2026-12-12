<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

#[Group('Email verification', weight: 2)]
class EmailVerificationController extends Controller
{
    /**
     * Verify email
     *
     * Confirms the email address using the link from the verification email.
     * Pass `id`, `hash`, `expires` and `signature` exactly as they appear in that link.
     * No token is needed, so the link works on any device.
     *
     * @unauthenticated
     */
    public function verify(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return response()->json(['message' => 'Invalid verification link.'], 403);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email is already verified.',
                'user' => new UserResource($user),
            ]);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return response()->json([
            'message' => 'Email has been verified.',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Confirm new email
     *
     * Applies an email change using the link sent to the new address (see `PUT /profile/email`).
     * Pass `id`, `hash`, `expires` and `signature` exactly as they appear in that link.
     * The link stops working if another change was requested after it.
     *
     * @unauthenticated
     */
    public function confirmEmailChange(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::find($id);

        if (! $user?->pending_email || ! hash_equals(sha1($user->pending_email), $hash)) {
            return response()->json(['message' => 'Invalid or outdated confirmation link.'], 403);
        }

        // The address could have been taken by another account since the request.
        if (User::where('email', $user->pending_email)->exists()) {
            throw ValidationException::withMessages(['email' => ['This email is already used by another account.']]);
        }

        $user->forceFill([
            'email' => $user->pending_email,
            'pending_email' => null,
            'email_verified_at' => now(),
        ])->save();

        return response()->json([
            'message' => 'Email has been changed.',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Resend verification email
     */
    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email is already verified.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.'], 202);
    }
}
