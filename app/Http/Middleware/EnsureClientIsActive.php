<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the storefront session when the authenticated client is deactivated.
 */
class EnsureClientIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user instanceof Client) {
            $user->refresh();
            if (! $user->is_active) {
                Auth::guard('web')->logout();
                if ($request->hasSession()) {
                    $request->session()->regenerateToken();
                }
            }
        }

        return $next($request);
    }
}
