<?php

namespace App\Services;

use App\Models\Client;
use App\Services\Auth\ClientAccessRevocation;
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

        app(ClientAccessRevocation::class)->invalidateDatabaseSessions((int) $client->id);
    }
}
