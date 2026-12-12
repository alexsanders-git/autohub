<?php

namespace App\Providers;

use App\Models\User;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
            $minutes = (int) Config::get('auth.verification.expire', 60);

            // A relative signature does not depend on the host the API is reached through.
            $apiPath = URL::temporarySignedRoute(
                'api.v1.auth.verification.verify',
                now()->addMinutes($minutes),
                ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
                absolute: false,
            );

            $frontendUrl = Config::get('app.frontend_url');

            // Without a frontend (local development) the link hits the API directly.
            if (blank($frontendUrl)) {
                return url($apiPath);
            }

            // Frontend route: /verify-email/{id}/{hash}?expires=...&signature=...
            // The frontend passes these values unchanged to GET /api/v1/auth/email/verify/{id}/{hash}.
            $query = (string) parse_url($apiPath, PHP_URL_QUERY);

            return rtrim($frontendUrl, '/').'/verify-email/'.$user->getKey().'/'
                .sha1($user->getEmailForVerification()).'?'.$query;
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
