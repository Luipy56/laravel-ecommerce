<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Support\AdminLoginGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends an admin session on staging/production when the account still uses the default password.
 */
class RejectDefaultAdminCredentials
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();
        if ($admin instanceof Admin) {
            $admin->refresh();
            if (AdminLoginGuard::shouldRejectAdminSession($admin)) {
                Auth::guard('admin')->logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                if ($request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized',
                    ], 401);
                }
            }
        }

        return $next($request);
    }
}
