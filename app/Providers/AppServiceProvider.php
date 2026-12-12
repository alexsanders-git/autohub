<?php

namespace App\Providers;

use App\Models\User;
use App\Support\FrontendLink;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Password rules shared by the admin panel and the API.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->configureRateLimiting();
        $this->configureAuthEmails();
        $this->configureApiDocs();
    }

    private function configureRateLimiting(): void
    {
        // Brute-force protection: limit by email + IP, and by IP alone.
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Endpoints that send emails.
        RateLimiter::for('auth-emails', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        // Seller's phone and VIN on post pages: enough for people, slows down scrapers.
        RateLimiter::for('post-contacts', fn (Request $request) => Limit::perMinute(20)->by($request->user('sanctum')?->id ?: $request->ip()));
    }

    /**
     * Links in auth emails point to the frontend, which then calls the API.
     * This way the same email works for the website and the mobile app.
     */
    private function configureAuthEmails(): void
    {
        VerifyEmail::createUrlUsing(function (User $user) {
            $hash = sha1($user->getEmailForVerification());

            // Frontend route: /verify-email/{id}/{hash}?expires=...&signature=...
            // The frontend passes these values unchanged to GET /api/v1/auth/email/verify/{id}/{hash}.
            return FrontendLink::signedRoute(
                'api.v1.auth.verification.verify',
                ['id' => $user->getKey(), 'hash' => $hash],
                "/verify-email/{$user->getKey()}/{$hash}",
                (int) Config::get('auth.verification.expire', 60),
            );
        });

        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $baseUrl = Config::get('app.frontend_url') ?: Config::get('app.url');

            // Frontend route: /reset-password?token=...&email=...
            return rtrim($baseUrl, '/').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
    }

    private function configureApiDocs(): void
    {
        Scramble::configure()->withDocumentTransformers(function (OpenApi $openApi) {
            $openApi->secure(SecurityScheme::http('bearer'));
        });
    }
}
