<?php

namespace App\Services\Auth;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Stops remember-me re-login and drops database sessions after a client is deactivated.
 * sessions.user_id is shared with the admin guard; a colliding admin id is rare.
 */
class ClientAccessRevocation
{
    public function revoke(Client $client): void
    {
        $client->forceFill([
            'remember_token' => Str::random(60),
        ])->save();

        $this->invalidateDatabaseSessions((int) $client->id);
    }

    public function invalidateDatabaseSessions(int $clientId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table', 'sessions');
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::table($table)->where('user_id', $clientId)->delete();
    }
}
