<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientContact;
use App\Models\Order;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminClientUpdateAnonymizeTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): void
    {
        $this->seed(AdminSeeder::class);
        $this->withCredentials();
        $this->postJson('/api/v1/admin/login', [
            'username' => 'manager',
            'password' => 'admin',
        ])->assertOk();
    }

    private function makeClient(array $overrides = []): Client
    {
        return Client::create(array_merge([
            'type' => 'person',
            'identification' => '12345678A',
            'login_email' => 'client.update@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'is_active' => true,
        ], $overrides));
    }

    public function test_guest_cannot_update_or_anonymize_client(): void
    {
        $client = $this->makeClient();

        $this->putJson("/api/v1/admin/clients/{$client->id}", [
            'type' => 'person',
            'login_email' => 'other@example.com',
            'is_active' => true,
        ])->assertStatus(401);

        $this->postJson("/api/v1/admin/clients/{$client->id}/anonymize")
            ->assertStatus(401);
    }

    public function test_admin_can_update_client_core_fields(): void
    {
        $this->loginAsAdmin();
        $client = $this->makeClient();

        $response = $this->putJson("/api/v1/admin/clients/{$client->id}", [
            'type' => 'company',
            'identification' => 'B12345678',
            'login_email' => 'updated.client@example.com',
            'is_active' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'company')
            ->assertJsonPath('data.login_email', 'updated.client@example.com')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonMissingPath('data.password');

        $client->refresh();
        $this->assertSame('company', $client->type);
        $this->assertSame('updated.client@example.com', $client->login_email);
        $this->assertFalse($client->is_active);
        $this->assertSame('B12345678', $client->identification);
    }

    public function test_admin_update_rejects_duplicate_email(): void
    {
        $this->loginAsAdmin();
        $this->makeClient(['login_email' => 'taken@example.com']);
        $other = $this->makeClient(['login_email' => 'free@example.com', 'identification' => '87654321B']);

        $this->putJson("/api/v1/admin/clients/{$other->id}", [
            'type' => 'person',
            'login_email' => 'taken@example.com',
            'is_active' => true,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['login_email']);
    }

    public function test_admin_can_manage_contacts_and_addresses(): void
    {
        $this->loginAsAdmin();
        $client = $this->makeClient();

        $contactRes = $this->postJson("/api/v1/admin/clients/{$client->id}/contacts", [
            'name' => 'Ada',
            'surname' => 'Lovelace',
            'phone' => '600111222',
            'email' => 'ada@example.com',
            'is_primary' => true,
        ]);
        $contactRes->assertCreated()->assertJsonPath('data.name', 'Ada');
        $contactId = $contactRes->json('data.id');

        $this->putJson("/api/v1/admin/clients/{$client->id}/contacts/{$contactId}", [
            'name' => 'Ada',
            'surname' => 'Byron',
            'is_primary' => true,
        ])->assertOk()->assertJsonPath('data.surname', 'Byron');

        $addressRes = $this->postJson("/api/v1/admin/clients/{$client->id}/addresses", [
            'type' => 'shipping',
            'street' => 'Carrer Major 1',
            'city' => 'Barcelona',
            'postal_code' => '08001',
            'is_primary' => true,
        ]);
        $addressRes->assertCreated()->assertJsonPath('data.city', 'Barcelona');
        $addressId = $addressRes->json('data.id');

        $this->deleteJson("/api/v1/admin/clients/{$client->id}/contacts/{$contactId}")
            ->assertStatus(204);
        $this->assertFalse(ClientContact::find($contactId)->is_active);

        $this->deleteJson("/api/v1/admin/clients/{$client->id}/addresses/{$addressId}")
            ->assertStatus(204);
        $this->assertFalse(ClientAddress::find($addressId)->is_active);
    }

    public function test_admin_anonymize_scrubs_pii_and_keeps_orders(): void
    {
        $this->loginAsAdmin();
        $client = $this->makeClient();

        $contact = $client->contacts()->create([
            'name' => 'Maria',
            'surname' => 'Garcia',
            'phone' => '600000001',
            'email' => 'maria@example.com',
            'is_primary' => true,
            'is_active' => true,
        ]);

        $address = $client->addresses()->create([
            'type' => 'shipping',
            'label' => 'Home',
            'street' => 'Carrer Test 9',
            'city' => 'Girona',
            'province' => 'Girona',
            'postal_code' => '17001',
            'is_primary' => true,
            'is_active' => true,
        ]);

        $order = Order::create([
            'client_id' => $client->id,
            'kind' => 'order',
            'status' => 'pending',
            'order_date' => now(),
        ]);

        $response = $this->postJson("/api/v1/admin/clients/{$client->id}/anonymize");
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_active', false)
            ->assertJsonMissingPath('data.password');

        $client->refresh();
        $this->assertFalse($client->is_active);
        $this->assertNull($client->identification);
        $this->assertSame('deleted_'.$client->id.'@deleted.invalid', $client->login_email);

        $contact->refresh();
        $this->assertFalse($contact->is_active);
        $this->assertSame('[deleted]', $contact->name);
        $this->assertNull($contact->phone);
        $this->assertNull($contact->email);

        $address->refresh();
        $this->assertFalse($address->is_active);
        $this->assertSame('[deleted]', $address->street);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'client_id' => $client->id,
        ]);
    }
}
