<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RegionController;
use App\Http\Controllers\Api\V1\SpecificationController;
use App\Http\Controllers\Api\V1\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Routes that require a confirmed email should use the "verified" middleware:
| unverified users get 403 there, but can still use everything else.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::prefix('auth')->name('auth.')->group(function () {
        // Guests
        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:auth-emails')
            ->name('register');
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:login')
            ->name('login');

        Route::post('forgot-password', [PasswordResetController::class, 'forgot'])
            ->middleware('throttle:auth-emails')
            ->name('password.forgot');
        Route::post('reset-password', [PasswordResetController::class, 'reset'])
            ->middleware('throttle:auth-emails')
            ->name('password.reset');

        // The link from the email carries a signature, so no token is required.
        Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware(['signed:relative', 'throttle:6,1'])
            ->whereNumber('id')
            ->name('verification.verify');

        // Link from the "confirm your new email" message; signed, no token required.
        Route::get('email/change/{id}/{hash}', [EmailVerificationController::class, 'confirmEmailChange'])
            ->middleware(['signed:relative', 'throttle:6,1'])
            ->whereNumber('id')
            ->name('email-change.confirm');

        // Authenticated users (verified or not)
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('email/resend', [EmailVerificationController::class, 'resend'])
                ->middleware('throttle:auth-emails')
                ->name('verification.resend');
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'password'])
            ->middleware('throttle:6,1')
            ->name('profile.password');
        Route::put('profile/email', [ProfileController::class, 'email'])
            ->middleware('throttle:auth-emails')
            ->name('profile.email');
        Route::delete('profile', [ProfileController::class, 'destroy'])
            ->middleware('throttle:6,1')
            ->name('profile.destroy');
        Route::get('profile/posts', [PostController::class, 'mine'])->name('profile.posts');
        Route::get('profile/posts/counts', [PostController::class, 'mineCounts'])->name('profile.posts.counts');

        // Posts are changed by id: the slug changes together with the title.
        Route::post('posts', [PostController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('posts.store');
        Route::patch('posts/{post}', [PostController::class, 'update'])->whereNumber('post')->name('posts.update');
        Route::delete('posts/{post}', [PostController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');
        Route::post('posts/{post}/renew', [PostController::class, 'renew'])->whereNumber('post')->name('posts.renew');
    });

    // Public dictionaries (read-only)
    Route::get('regions', [RegionController::class, 'index'])->name('regions.index');
    Route::get('regions/{region:slug}/cities', [RegionController::class, 'cities'])->name('regions.cities');

    Route::get('vehicle-types', [VehicleController::class, 'types'])->name('vehicle-types.index');
    Route::get('vehicle-types/{vehicleType:slug}/body-types', [VehicleController::class, 'bodyTypes'])->name('vehicle-types.body-types');
    Route::get('specifications', [SpecificationController::class, 'index'])->name('specifications.index');
    Route::get('brands', [VehicleController::class, 'brands'])->name('brands.index');
    Route::get('brands/{brand:slug}/models', [VehicleController::class, 'models'])->name('brands.models');

    // Public posts; the author also sees their unpublished post here when sending the token.
    Route::get('posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');
    Route::get('posts/{post:slug}/similar', [PostController::class, 'similar'])->name('posts.similar');
    // Contacts are requested separately (on click), so they are not scraped with the post page.
    Route::middleware('throttle:post-contacts')->group(function () {
        Route::get('posts/{post:slug}/phone', [PostController::class, 'phone'])->name('posts.phone');
        Route::get('posts/{post:slug}/vin', [PostController::class, 'vin'])->name('posts.vin');
    });
});
