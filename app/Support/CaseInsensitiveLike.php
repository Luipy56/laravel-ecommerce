<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Driver-aware LIKE for text search: PostgreSQL uses ILIKE; SQLite/MySQL keep LIKE
 * (SQLite LIKE is already ASCII case-insensitive, which matches PHPUnit).
 */
final class CaseInsensitiveLike
{
    public static function operator(?string $connection = null): string
    {
        $name = $connection ?? (string) config('database.default');
        $driver = DB::connection($name !== '' ? $name : null)->getDriverName();

        return $driver === 'pgsql' ? 'ilike' : 'like';
    }

    /**
     * Wrap a user search term as a contains pattern and escape LIKE wildcards.
     */
    public static function containsPattern(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }
}
