<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows the request only for administrators. Use after "auth:sanctum":
 * Route::middleware(['auth:sanctum', 'admin'])->...
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'This action is available to administrators only.');
        }

        return $next($request);
    }
}
