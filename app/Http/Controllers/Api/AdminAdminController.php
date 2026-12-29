<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\AdminLoginGuard;
use App\Support\CaseInsensitiveLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Admin CRUD for admin users (list, create, show, update, soft delete).
 * Never expose password in responses.
 */
class AdminAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Admin::query()->orderBy('username');

        if ($request->filled('search')) {
            $term = CaseInsensitiveLike::containsPattern($request->string('search')->trim()->toString());
            $query->where('username', CaseInsensitiveLike::operator(), $term);
        }
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
        $admins = $query->paginate($perPage, ['id', 'username', 'is_active', 'last_login_at', 'created_at']);

        $data = $admins->getCollection()->map(fn ($a) => [
            'id' => $a->id,
            'username' => $a->username,
            'is_active' => (bool) $a->is_active,
            'last_login_at' => $a->last_login_at?->toIso8601String(),
            'created_at' => $a->created_at?->toIso8601String(),
        ])->values()->all();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $admins->currentPage(),
                'last_page' => $admins->lastPage(),
                'per_page' => $admins->perPage(),
                'total' => $admins->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:admins,username'],
            'password' => ['required', 'string', 'max:255', Password::defaults()],
            'is_active' => ['boolean'],
        ]);
        $validated['is_active'] = $validated['is_active'] ?? true;
        $this->rejectDefaultPassword($validated['password'] ?? null);

        $admin = Admin::create($validated);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $admin->id,
                'username' => $admin->username,
                'is_active' => (bool) $admin->is_active,
            ],
        ], 201);
    }

    public function show(Admin $admin): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $admin->id,
                'username' => $admin->username,
                'is_active' => (bool) $admin->is_active,
                'last_login_at' => $admin->last_login_at?->toIso8601String(),
                'created_at' => $admin->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $request, Admin $admin): JsonResponse
    {
        $rules = [
            'username' => ['required', 'string', 'max:255', 'unique:admins,username,' . $admin->id],
            'is_active' => ['boolean'],
        ];
        if ($request->filled('password')) {
            $rules['password'] = ['string', 'max:255', Password::defaults()];
        }
        $validated = $request->validate($rules);
        $this->rejectDefaultPassword($validated['password'] ?? null);

        $wasActive = (bool) $admin->is_active;
        $admin->username = $validated['username'];
        $admin->is_active = $validated['is_active'] ?? $admin->is_active;
        if (! empty($validated['password'])) {
            $admin->password = $validated['password'];
        }
        $admin->save();

        if ($wasActive && ! $admin->is_active) {
            $this->dropCurrentSessionIfDeactivated($request, $admin);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $admin->id,
                'username' => $admin->username,
                'is_active' => (bool) $admin->is_active,
            ],
        ]);
    }

    public function destroy(Request $request, Admin $admin): JsonResponse
    {
        $admin->update(['is_active' => false]);
        $this->dropCurrentSessionIfDeactivated($request, $admin);

        return response()->json(['success' => true]);
    }

    /**
     * If the operator deactivated their own account, drop this session immediately.
     * Other sessions for that account are rejected on the next request by EnsureAdminIsActive.
     */
    private function dropCurrentSessionIfDeactivated(Request $request, Admin $admin): void
    {
        $current = Auth::guard('admin')->user();
        if (! $current instanceof Admin || (int) $current->id !== (int) $admin->id) {
            return;
        }

        Auth::guard('admin')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    private function rejectDefaultPassword(?string $password): void
    {
        if (AdminLoginGuard::shouldRejectPassword($password)) {
            throw ValidationException::withMessages([
                'password' => ['This password is not allowed.'],
            ]);
        }
    }
}
