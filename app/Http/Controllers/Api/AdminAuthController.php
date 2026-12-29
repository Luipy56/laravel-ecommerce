<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\AdminLoginGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (AdminLoginGuard::shouldRejectPassword($validated['password'])) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 422);
        }

        $validated['is_active'] = true;
        if (! Auth::guard('admin')->attempt($validated)) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 422);
        }
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        if (! $admin->is_active || AdminLoginGuard::shouldRejectAdminSession($admin)) {
            Auth::guard('admin')->logout();

            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 422);
        }
        $admin->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        return response()->json(['success' => true, 'data' => ['username' => Auth::guard('admin')->user()->username]]);
    }

    /**
     * Local-only helper: start an admin session without shipping credentials to the SPA.
     */
    public function devAutoLogin(Request $request): JsonResponse
    {
        if (! AdminLoginGuard::autoLoginEnabled()) {
            abort(404);
        }

        $admin = Admin::query()
            ->where('username', 'admin')
            ->where('is_active', true)
            ->first();

        if (! $admin) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 422);
        }

        Auth::guard('admin')->login($admin);
        $admin->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        return response()->json(['success' => true, 'data' => ['username' => $admin->username]]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['success' => true]);
    }
}
