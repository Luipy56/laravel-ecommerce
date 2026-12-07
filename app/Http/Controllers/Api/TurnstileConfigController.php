<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\TurnstileVerifier;
use Illuminate\Http\JsonResponse;

class TurnstileConfigController extends Controller
{
    public function __invoke(TurnstileVerifier $turnstile): JsonResponse
    {
        $enabled = $turnstile->isEnabledForUi();

        return response()->json([
            'success' => true,
            'data' => [
                'enabled' => $enabled,
                'site_key' => $enabled ? $turnstile->siteKey() : null,
            ],
        ]);
    }
}
