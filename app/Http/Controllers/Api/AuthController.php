<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientConsent;
use App\Services\Auth\TurnstileVerifier;
use App\Support\MailLocale;
use App\Support\ValidationRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login_email' => ['required', 'string', ValidationRules::emailDns()],
            'password' => ['required', 'string'],
        ]);

        $client = Client::query()->where('login_email', $validated['login_email'])->first();
        if ($client && ($client->password === null || $client->password === '')) {
            return response()->json([
                'success' => false,
                'message' => __('auth.google_password_required'),
                'errors' => ['login_email' => [__('auth.google_password_required')]],
            ], 422);
        }

        if (! Auth::attempt(['login_email' => $validated['login_email'], 'password' => $validated['password']], $request->boolean('remember'))) {
            return response()->json([
                'success' => false,
                'message' => __('auth.failed'),
                'errors' => ['login_email' => [__('auth.failed')]],
            ], 422);
        }

        $client = Auth::user();
        if (! $client instanceof Client || ! $client->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'success' => false,
                'message' => __('auth.account_inactive'),
                'errors' => ['login_email' => [__('auth.account_inactive')]],
            ], 422);
        }

        $request->session()->regenerate();
        $client = Auth::user();
        $client->load(['contacts' => fn ($q) => $q->where('is_primary', true)]);
        $primary = $client->contacts->first();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $client->id,
                'login_email' => $client->login_email,
                'type' => $client->type,
                'identification' => $client->identification,
                'name' => $primary?->name,
                'surname' => $primary?->surname,
                'email_verified' => $client->hasVerifiedEmail(),
                'email_verified_at' => $client->email_verified_at?->toIso8601String(),
            ],
        ]);
    }

    public function register(Request $request, TurnstileVerifier $turnstile): JsonResponse
    {
        // Honeypot: bots that fill `website` get a benign success with no Client / session.
        if (filled($request->input('website'))) {
            $type = $request->input('type');
            if (! in_array($type, ['person', 'company'], true)) {
                $type = 'person';
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => 0,
                    'login_email' => (string) $request->input('login_email', ''),
                    'type' => $type,
                    'identification' => null,
                    'name' => (string) $request->input('name', ''),
                    'surname' => $request->input('surname'),
                    'email_verified' => false,
                    'email_verified_at' => null,
                ],
            ]);
        }

        $turnstileToken = $request->input('turnstile_token')
            ?? $request->input('cf-turnstile-response');

        if (! $turnstile->verify(is_string($turnstileToken) ? $turnstileToken : null, $request->ip())) {
            $message = __('auth.turnstile_failed');

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => ['turnstile_token' => [$message]],
            ], 422);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:person,company'],
            'identification' => ['nullable', 'string', 'max:20'],
            'login_email' => ['required', 'string', 'max:255', ValidationRules::emailDns(), 'unique:clients,login_email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'name' => ['required', 'string', 'max:255'],
            'surname' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address_street' => ['nullable', 'string', 'max:255'],
            'address_city' => ['nullable', 'string', 'max:100'],
            'address_province' => ['nullable', 'string', 'max:100'],
            'address_postal_code' => ['required', 'string', 'regex:/^\d{1,20}$/'],
            'accept_privacy' => ['required', 'accepted'],
            'accept_marketing' => ['nullable', 'boolean'],
        ]);

        $client = Client::create([
            'type' => $validated['type'],
            'identification' => $validated['identification'] ?? null,
            'login_email' => $validated['login_email'],
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        $client->contacts()->create([
            'name' => $validated['name'],
            'surname' => $validated['surname'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['login_email'],
            'is_primary' => true,
            'is_active' => true,
        ]);

        if (! empty($validated['address_street']) || ! empty($validated['address_city'])) {
            $client->addresses()->create([
                'type' => 'shipping',
                'street' => $validated['address_street'] ?? '',
                'city' => $validated['address_city'] ?? '',
                'province' => $validated['address_province'] ?? null,
                'postal_code' => $validated['address_postal_code'] ?? null,
                'is_active' => true,
            ]);
        }

        $policyVersion = config('app.privacy_policy_version', '2026-05-05');
        $ip = $request->ip();
        $ua = $request->userAgent();

        $client->consents()->create([
            'type' => 'privacy_policy',
            'version' => $policyVersion,
            'accepted' => true,
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        if ($request->boolean('accept_marketing')) {
            $client->consents()->create([
                'type' => 'marketing',
                'version' => $policyVersion,
                'accepted' => true,
                'ip_address' => $ip,
                'user_agent' => $ua,
            ]);
        }

        Auth::login($client);
        $request->session()->regenerate();

        $locale = MailLocale::resolve($request->getPreferredLanguage(config('app.available_locales', ['ca', 'es', 'en'])));
        app()->setLocale($locale);

        $client->sendEmailVerificationNotification();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $client->id,
                'login_email' => $client->login_email,
                'type' => $client->type,
                'identification' => $client->identification,
                'name' => $validated['name'],
                'surname' => $validated['surname'] ?? null,
                'email_verified' => false,
                'email_verified_at' => null,
            ],
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['success' => true]);
    }

    public function user(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['success' => true, 'data' => null]);
        }

        $client = $request->user();
        if ($client instanceof Client) {
            $client->refresh();
        }
        if (! $client instanceof Client || ! $client->is_active) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            return response()->json(['success' => true, 'data' => null]);
        }
        $client->load(['contacts' => fn ($q) => $q->where('is_primary', true), 'addresses']);

        $primary = $client->contacts->first();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $client->id,
                'login_email' => $client->login_email,
                'type' => $client->type,
                'identification' => $client->identification,
                'name' => $primary?->name,
                'surname' => $primary?->surname,
                'phone' => $primary?->phone ?? $primary?->client?->contacts->first()?->phone,
                'address' => $client->addresses->first() ? [
                    'street' => $client->addresses->first()->street,
                    'city' => $client->addresses->first()->city,
                    'province' => $client->addresses->first()->province,
                    'postal_code' => $client->addresses->first()->postal_code,
                ] : null,
                'email_verified' => $client->hasVerifiedEmail(),
                'email_verified_at' => $client->email_verified_at?->toIso8601String(),
            ],
        ]);
    }
}
