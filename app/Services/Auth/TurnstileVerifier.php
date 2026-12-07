<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileVerifier
{
    public const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /**
     * Whether register must pass a Turnstile check in this environment.
     * Fail closed when secret is missing on production/staging.
     */
    public function isRequired(): bool
    {
        if (filled(config('services.turnstile.secret_key'))) {
            return true;
        }

        return app()->environment('production', 'staging');
    }

    /**
     * Public site key present → SPA should render the widget.
     */
    public function isEnabledForUi(): bool
    {
        return filled(config('services.turnstile.site_key'));
    }

    public function siteKey(): ?string
    {
        $key = config('services.turnstile.site_key');

        return filled($key) ? (string) $key : null;
    }

    /**
     * Verify a Turnstile response token with Cloudflare siteverify.
     * When not required (local/testing without secret), returns true without calling the API.
     */
    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (! $this->isRequired()) {
            return true;
        }

        $secret = config('services.turnstile.secret_key');
        if (! filled($secret)) {
            Log::warning('Turnstile secret missing; rejecting registration (fail closed).');

            return false;
        }

        if (! filled($token)) {
            return false;
        }

        $payload = [
            'secret' => $secret,
            'response' => $token,
        ];
        if (filled($remoteIp)) {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post(self::SITEVERIFY_URL, $payload);
        } catch (\Throwable $e) {
            Log::warning('Turnstile siteverify request failed', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Turnstile siteverify HTTP error', [
                'status' => $response->status(),
            ]);

            return false;
        }

        return (bool) $response->json('success');
    }
}
