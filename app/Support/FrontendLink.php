<?php

namespace App\Support;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * Links in emails point to the frontend, which then calls the API with the same values.
 * This way one email works for the website and the mobile app.
 */
class FrontendLink
{
    /**
     * A signed API route as a frontend link: "<FRONTEND_URL><frontendPath>?expires=...&signature=...".
     * The frontend passes the path values and the query unchanged to the API route.
     * Without FRONTEND_URL (local development) the link hits the API directly.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function signedRoute(string $route, array $parameters, string $frontendPath, int $minutes): string
    {
        // A relative signature does not depend on the host the API is reached through.
        $apiPath = URL::temporarySignedRoute($route, now()->addMinutes($minutes), $parameters, absolute: false);

        $frontendUrl = Config::get('app.frontend_url');

        if (blank($frontendUrl)) {
            return url($apiPath);
        }

        $query = (string) parse_url($apiPath, PHP_URL_QUERY);

        return rtrim($frontendUrl, '/').'/'.ltrim($frontendPath, '/').'?'.$query;
    }
}
