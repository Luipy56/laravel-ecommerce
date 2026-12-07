<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * GDPR Art. 17 — anonymise a client while retaining fiscal records
 * (orders, payments, invoices) for Spanish tax retention (7 years).
 */
class ClientAnonymizationService
{
    /**
     * Scrub PII, deactivate the account, and best-effort invalidate sessions.
     * Does not log the client out of the current request (caller handles that for self-service).
     */
    public function anonymize(Client $client): void
    {
        $client->update([
            'identification' => null,
            'login_email' => 'deleted_'.$client->id.'@deleted.invalid',
            'is_active' => false,
            'password' => Str::random(64),
            'remember_token' => null,
            'google_sub' => null,
        ]);

        $client->contacts()->update([
            'is_active' => false,
            'name' => '[deleted]',
            'surname' => null,
            'phone' => null,
            'phone2' => null,
            'email' => null,
        ]);

        $client->addresses()->update([
            'is_active' => false,
            'label' => null,
            'street' => '[deleted]',
            'city' => '[deleted]',
            'province' => null,
            'postal_code' => null,
        ]);

        $client->personalizedSolutions()->update([
            'email' => null,
            'phone' => null,
            'address_street' => null,
            'address_city' => null,
            'address_province' => null,
            'address_postal_code' => null,
            'address_note' => null,
        ]);

        $this->invalidateDatabaseSessions($client->id);
    }

    /**
     * Best-effort: remove database sessions for this user id.
     * Note: sessions.user_id is shared by client and admin guards; collisions are rare.
     */
    private function invalidateDatabaseSessions(int $clientId): void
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
