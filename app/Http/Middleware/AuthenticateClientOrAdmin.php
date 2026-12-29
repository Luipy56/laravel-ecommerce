<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows storefront (`web` guard / Client) or admin (`admin` guard / Admin).
 */
class AuthenticateClientOrAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = $request->user();
        if ($client !== null && isset($client->is_active)) {
            $client->refresh();
            if (! $client->is_active) {
                $client = null;
            }
        }

        if ($request->user('admin') !== null || $client !== null) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => __('auth.unauthenticated'),
        ], 401);
    }
}
