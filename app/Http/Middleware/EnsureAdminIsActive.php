<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the admin session when the authenticated operator has been deactivated.
 */
class EnsureAdminIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();
        if ($admin instanceof Admin) {
            $admin->refresh();
            if (! $admin->is_active) {
                Auth::guard('admin')->logout();
                if ($request->hasSession()) {
                    $request->session()->regenerateToken();
                }

                if ($request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => __('auth.unauthenticated'),
                    ], 401);
                }
            }
        }

        return $next($request);
    }
}
