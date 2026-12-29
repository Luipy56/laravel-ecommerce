<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientContact;
use App\Services\Auth\ClientAccessRevocation;
use App\Services\ClientAnonymizationService;
use App\Support\CaseInsensitiveLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin: list, show, update clients; manage contacts/addresses; GDPR anonymise.
 * Never expose password.
 */
class AdminClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Client::query()
            ->withCount(['contacts', 'addresses'])
            ->with(['contacts' => fn ($q) => $q->where('is_active', true)->orderByDesc('is_primary')->orderBy('id')])
            ->orderBy('login_email');

        if ($request->filled('search')) {
            $term = CaseInsensitiveLike::containsPattern($request->string('search')->trim()->toString());
            $op = CaseInsensitiveLike::operator();
            $query->where(function ($q) use ($term, $op) {
                $q->where('login_email', $op, $term)
                    ->orWhere('identification', $op, $term)
                    ->orWhereHas('contacts', fn ($sub) => $sub->where('is_active', true)
                        ->where(function ($s) use ($term, $op) {
                            $s->where('name', $op, $term)
                                ->orWhere('surname', $op, $term)
                                ->orWhere('email', $op, $term)
                                ->orWhere('phone', $op, $term);
                        }));
            });
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
        $clients = $query->paginate($perPage);

        $data = $clients->getCollection()->map(function ($c) {
            $primary = $c->contacts->first(fn ($x) => $x->is_primary) ?? $c->contacts->first();

            return [
                'id' => $c->id,
                'type' => $c->type,
                'identification' => $c->identification,
                'login_email' => $c->login_email,
                'is_active' => (bool) $c->is_active,
                'contacts_count' => $c->contacts_count ?? 0,
                'addresses_count' => $c->addresses_count ?? 0,
                'primary_contact_name' => $primary ? trim($primary->name.' '.($primary->surname ?? '')) : null,
                '_decryption_error' => $c->hasDecryptionErrors(),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'per_page' => $clients->perPage(),
                'total' => $clients->total(),
            ],
        ]);
    }

    public function show(Client $client): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->formatClient($client),
        ]);
    }

    public function update(Request $request, Client $client, ClientAccessRevocation $revocation): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:person,company'],
            'identification' => ['nullable', 'string', 'max:20'],
            'login_email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('clients', 'login_email')->ignore($client->id),
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $wasActive = (bool) $client->is_active;

        $client->update([
            'type' => $validated['type'],
            'identification' => $validated['identification'] ?? null,
            'login_email' => $validated['login_email'],
            'is_active' => $validated['is_active'],
        ]);

        if ($wasActive && ! $validated['is_active']) {
            $revocation->revoke($client->fresh());
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatClient($client->fresh()),
        ]);
    }

    /**
     * GDPR anonymise (not hard-delete). Orders/payments/invoices retained.
     */
    public function anonymize(Client $client, ClientAnonymizationService $anonymizer): JsonResponse
    {
        $anonymizer->anonymize($client);

        return response()->json([
            'success' => true,
            'data' => $this->formatClient($client->fresh()),
            'message' => 'Client anonymised.',
        ]);
    }

    public function storeContact(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'surname' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'phone2' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_primary' => ['boolean'],
        ]);

        if (! empty($validated['is_primary'])) {
            $client->contacts()->update(['is_primary' => false]);
        }

        $contact = $client->contacts()->create([
            'name' => $validated['name'],
            'surname' => $validated['surname'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'phone2' => $validated['phone2'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_primary' => $validated['is_primary'] ?? false,
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'data' => $this->formatContact($contact)], 201);
    }

    public function updateContact(Request $request, Client $client, int $contact): JsonResponse
    {
        $model = ClientContact::where('client_id', $client->id)->findOrFail($contact);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'surname' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'phone2' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_primary' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if (! empty($validated['is_primary'])) {
            $client->contacts()->update(['is_primary' => false]);
        }

        $model->update([
            'name' => $validated['name'] ?? $model->name,
            'surname' => array_key_exists('surname', $validated) ? $validated['surname'] : $model->surname,
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $model->phone,
            'phone2' => array_key_exists('phone2', $validated) ? $validated['phone2'] : $model->phone2,
            'email' => array_key_exists('email', $validated) ? $validated['email'] : $model->email,
            'is_primary' => $validated['is_primary'] ?? $model->is_primary,
            'is_active' => $validated['is_active'] ?? $model->is_active,
        ]);

        return response()->json(['success' => true, 'data' => $this->formatContact($model->fresh())]);
    }

    public function destroyContact(Client $client, int $contact): JsonResponse
    {
        $model = ClientContact::where('client_id', $client->id)->findOrFail($contact);
        $model->update(['is_active' => false]);

        return response()->json(['success' => true], 204);
    }

    public function storeAddress(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:shipping,installation,other'],
            'label' => ['nullable', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'regex:/^\d{1,20}$/'],
            'is_primary' => ['boolean'],
        ]);

        if (! empty($validated['is_primary'])) {
            $client->addresses()->update(['is_primary' => false]);
        }

        $address = $client->addresses()->create([
            'type' => $validated['type'],
            'label' => $validated['label'] ?? null,
            'street' => $validated['street'],
            'city' => $validated['city'],
            'province' => $validated['province'] ?? null,
            'postal_code' => $validated['postal_code'],
            'is_primary' => $validated['is_primary'] ?? false,
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'data' => $this->formatAddress($address)], 201);
    }

    public function updateAddress(Request $request, Client $client, int $address): JsonResponse
    {
        $model = ClientAddress::where('client_id', $client->id)->findOrFail($address);
        $validated = $request->validate([
            'type' => ['sometimes', 'string', 'in:shipping,installation,other'],
            'label' => ['nullable', 'string', 'max:100'],
            'street' => ['sometimes', 'string', 'max:255'],
            'city' => ['sometimes', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'string', 'regex:/^\d{1,20}$/'],
            'is_primary' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if (array_key_exists('is_primary', $validated) && ! empty($validated['is_primary'])) {
            $client->addresses()->update(['is_primary' => false]);
        }

        $model->update($validated);

        return response()->json(['success' => true, 'data' => $this->formatAddress($model->fresh())]);
    }

    public function destroyAddress(Client $client, int $address): JsonResponse
    {
        $model = ClientAddress::where('client_id', $client->id)->findOrFail($address);
        $model->update(['is_active' => false]);

        return response()->json(['success' => true], 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatClient(Client $client): array
    {
        $client->load([
            'contacts' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('id'),
            'addresses' => fn ($q) => $q->orderBy('type')->orderBy('id'),
        ]);

        $contactsData = $client->contacts->map(fn ($c) => $this->formatContact($c))->values()->all();

        $decryptionError = $client->hasDecryptionErrors()
            || $client->contacts->contains(fn ($c) => $c->hasDecryptionErrors());

        return [
            'id' => $client->id,
            'type' => $client->type,
            'identification' => $client->identification,
            'login_email' => $client->login_email,
            'is_active' => (bool) $client->is_active,
            '_decryption_error' => $decryptionError,
            'contacts' => $contactsData,
            'addresses' => $client->addresses->map(fn ($a) => $this->formatAddress($a))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatContact(ClientContact $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'surname' => $c->surname,
            'phone' => $c->phone,
            'phone2' => $c->phone2,
            'email' => $c->email,
            'is_primary' => (bool) $c->is_primary,
            'is_active' => (bool) $c->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAddress(ClientAddress $a): array
    {
        return [
            'id' => $a->id,
            'type' => $a->type,
            'label' => $a->label,
            'street' => $a->street,
            'city' => $a->city,
            'province' => $a->province,
            'postal_code' => $a->postal_code,
            'is_primary' => (bool) $a->is_primary,
            'is_active' => (bool) $a->is_active,
        ];
    }
}
