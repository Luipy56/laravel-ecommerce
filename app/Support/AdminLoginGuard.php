<?php

namespace App\Support;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

/**
 * Staging and production must not accept the published default operator password
 * or expose a one-click admin login helper.
 */
final class AdminLoginGuard
{
    /**
     * Well-known local/dev seed password. Never accepted outside local/testing.
     */
    private const DEFAULT_OPERATOR_PASSWORD = 'admin';

    public static function autoLoginEnabled(): bool
    {
        return (bool) config('app.admin_auto_login')
            && app()->environment('local');
    }

    public static function allowsDefaultCredentials(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public static function isDefaultPassword(?string $plain): bool
    {
        return is_string($plain) && hash_equals(self::DEFAULT_OPERATOR_PASSWORD, $plain);
    }

    public static function adminUsesDefaultPassword(Admin $admin): bool
    {
        $hash = $admin->getAuthPassword();

        return is_string($hash) && $hash !== '' && Hash::check(self::DEFAULT_OPERATOR_PASSWORD, $hash);
    }

    public static function shouldRejectPassword(?string $plain): bool
    {
        return ! self::allowsDefaultCredentials() && self::isDefaultPassword($plain);
    }

    public static function shouldRejectAdminSession(Admin $admin): bool
    {
        return ! self::allowsDefaultCredentials() && self::adminUsesDefaultPassword($admin);
    }
}
