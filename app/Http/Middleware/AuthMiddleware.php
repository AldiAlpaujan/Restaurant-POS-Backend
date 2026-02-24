<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class AuthMiddleware extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Check if the request is for an API route or expects a JSON response
        if ($request->is('api/*') || $request->expectsJson()) {
            return null; // Return null to prevent redirect, leading to a 401 Unauthorized response
        }

        return route('login'); // Default redirect to login page for web routes
    }
}
