<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Support\AdminLoginGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $admin = $request->user('admin');
        if ($admin instanceof Admin) {
            $admin->refresh();
            if (! $admin->is_active || AdminLoginGuard::shouldRejectAdminSession($admin)) {
                Auth::guard('admin')->logout();
                $admin = null;
            }
        }

        if ($admin !== null || $client !== null) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => __('auth.unauthenticated'),
        ], 401);
    }
}
