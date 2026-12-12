<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\DictionaryController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\ProfileController;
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
        Route::get('profile/posts', [PostController::class, 'mine'])->name('profile.posts');
    });

    // Posts: reading is public, creating requires a verified email,
    // editing/deleting is allowed to the author or an admin (PostPolicy).
    Route::get('posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('posts/{post}', [PostController::class, 'show'])->name('posts.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('posts', [PostController::class, 'store'])->middleware('verified')->name('posts.store');
        Route::put('posts/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    });

    // Lists for form selects.
    Route::prefix('dictionaries')->name('dictionaries.')->controller(DictionaryController::class)->group(function () {
        Route::get('vehicle-types', 'vehicleTypes')->name('vehicle-types');
        Route::get('vehicle-types/{vehicleType}/body-types', 'bodyTypes')->name('body-types');
        Route::get('brands', 'brands')->name('brands');
        Route::get('brands/{brand}/models', 'models')->name('models');
        Route::get('transmissions', 'transmissions')->name('transmissions');
        Route::get('fuel-types', 'fuelTypes')->name('fuel-types');
        Route::get('conditions', 'conditions')->name('conditions');
        Route::get('regions', 'regions')->name('regions');
        Route::get('regions/{region}/cities', 'cities')->name('cities');
        Route::get('attributes', 'attributes')->name('attributes');
    });
});
