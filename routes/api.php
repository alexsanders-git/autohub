<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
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
    });

    // Public dictionaries (read-only)
    Route::get('regions', [RegionController::class, 'index'])->name('regions.index');
    Route::get('regions/{region:slug}/cities', [RegionController::class, 'cities'])->name('regions.cities');

    Route::get('vehicle-types', [VehicleController::class, 'types'])->name('vehicle-types.index');
    Route::get('vehicle-types/{vehicleType:slug}/body-types', [VehicleController::class, 'bodyTypes'])->name('vehicle-types.body-types');
    Route::get('specifications', [SpecificationController::class, 'index'])->name('specifications.index');
    Route::get('brands', [VehicleController::class, 'brands'])->name('brands.index');
    Route::get('brands/{brand:slug}/models', [VehicleController::class, 'models'])->name('brands.models');
});
