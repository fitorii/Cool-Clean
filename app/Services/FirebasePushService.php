<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebasePushService
{
    public function sendToUser(?User $user, string $title, string $body, array $data = []): void
    {
        if (! $user?->FCM_TOKEN) {
            return;
        }

        $credentials = $this->credentials();
        if (! $credentials) {
            return;
        }

        try {
            $accessToken = $this->accessToken($credentials);
            Http::withToken($accessToken)
                ->post('https://fcm.googleapis.com/v1/projects/'.$credentials['project_id'].'/messages:send', [
                    'message' => array_filter([
                        'token' => $user->FCM_TOKEN,
                        'notification' => ['title' => $title, 'body' => $body],
                        // FCM data values must be strings; the app reads them when the user taps.
                        'data' => $data ? array_map('strval', $data) : null,
                    ]),
                ])->throw();
        } catch (Throwable $exception) {
            // Push failure must not roll back a booking or payment transaction.
            Log::warning('Firebase push failed', ['message' => $exception->getMessage()]);
        }
    }

    public function sendToActiveDrivers(string $title, string $body, array $data = []): void
    {
        User::where('ROLE', 'DRIVER')->where('STATUS', 'ACTIVE')->whereNotNull('FCM_TOKEN')
            ->whereHas('driver', fn ($q) => $q->where('AVAILABILITY_STATUS', 'ONLINE'))
            ->each(fn (User $user) => $this->sendToUser($user, $title, $body, $data));
    }

    private function credentials(): ?array
    {
        $json = config('services.firebase.service_account_json');
        if (! $json) {
            $path = config('services.firebase.service_account_path');
            if (! $path || ! is_readable($path)) {
                return null;
            }
            $json = file_get_contents($path);
        }
        $credentials = json_decode($json, true);
        return isset($credentials['client_email'], $credentials['private_key'], $credentials['project_id']) ? $credentials : null;
    }

    private function accessToken(array $credentials): string
    {
        $now = time();
        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        openssl_sign($header.'.'.$claims, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        $assertion = $header.'.'.$claims.'.'.$this->base64Url($signature);

        return Http::asForm()->post($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ])->throw()->json('access_token');
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}