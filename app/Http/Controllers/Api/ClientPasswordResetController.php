<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Support\ValidationRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ClientPasswordResetController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login_email' => ['required', 'string', ValidationRules::emailDns()],
        ]);

        $client = Client::query()->where('login_email', $validated['login_email'])->first();
        if ($client !== null && ! $client->is_active) {
            return response()->json([
                'success' => false,
                'message' => __('passwords.user'),
                'errors' => ['login_email' => [__('passwords.user')]],
            ], 422);
        }

        $status = Password::broker('clients')->sendResetLink([
            'login_email' => $validated['login_email'],
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'success' => true,
                'message' => __($status),
            ]);
        }

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'success' => false,
                'message' => __($status),
            ], 429);
        }

        return response()->json([
            'success' => false,
            'message' => __('passwords.user'),
            'errors' => ['login_email' => [__('passwords.user')]],
        ], 422);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'login_email' => ['required', 'string', ValidationRules::emailDns()],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        // `validated()` does not include `password_confirmation` even when `password` uses `confirmed`.
        $passwordConfirmation = $request->input('password_confirmation', '');

        $client = Client::query()->where('login_email', $validated['login_email'])->first();
        if ($client !== null && ! $client->is_active) {
            return response()->json([
                'success' => false,
                'message' => __('passwords.token'),
                'errors' => ['token' => [__('passwords.token')]],
            ], 422);
        }

        $status = Password::broker('clients')->reset(
            [
                'login_email' => $validated['login_email'],
                'password' => $validated['password'],
                'password_confirmation' => is_string($passwordConfirmation) ? $passwordConfirmation : '',
                'token' => $validated['token'],
            ],
            function ($user, $password): void {
                $user->forceFill([
                    'password' => $password,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'success' => true,
                'message' => __($status),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __($status),
            'errors' => ['token' => [__($status)]],
        ], 422);
    }
}
