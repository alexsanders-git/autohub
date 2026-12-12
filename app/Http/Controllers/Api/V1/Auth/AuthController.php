<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

#[Group('Auth', weight: 1)]
class AuthController extends Controller
{
    /**
     * Register
     *
     * Creates an account and sends an email with a verification link.
     * The user is logged in right away, but stays unverified (`is_verified: false`)
     * and has limited access until the email is confirmed.
     *
     * @unauthenticated
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->except('password_confirmation'));

        // Triggers the verification email (MustVerifyEmail).
        event(new Registered($user));

        return $this->tokenResponse($user, 'registration', 201);
    }

    /**
     * Log in
     *
     * Returns a Bearer token. Unverified users can log in too: check `user.is_verified`.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        return $this->tokenResponse($user, $request->validated('device_name') ?: 'api');
    }

    /**
     * Log out
     *
     * Revokes the token used for this request.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function tokenResponse(User $user, string $tokenName, int $status = 200): JsonResponse
    {
        return response()->json([
            /** Bearer token for the Authorization header. */
            'token' => $user->createToken($tokenName)->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], $status);
    }
}
