<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class FirebasePushService
{
    public function sendToUser(?User $user, string $title, string $body, array $data = []): void
    {
        $context = [
            'userId' => $user?->ID,
            'type' => $data['type'] ?? null,
            'bookingNo' => $data['bookingNo'] ?? null,
        ];

        if (! $user) {
            $this->log('warning', 'skipped: no recipient user (booking has no linked user)', $context);
            return;
        }

        if (! $user->FCM_TOKEN) {
            $this->log('warning', 'skipped: recipient has no FCM token (not logged in on a phone, or logged out)', $context);
            return;
        }

        $context['token'] = $this->shortToken($user->FCM_TOKEN);

        $credentials = $this->credentials();
        if (! $credentials) {
            // credentials() already logged the exact reason.
            $this->log('warning', 'skipped: Firebase credentials not usable', $context);
            return;
        }

        $context['project'] = $credentials['project_id'];

        try {
            $accessToken = $this->accessToken($credentials);
            $response = Http::withToken($accessToken)
                ->post('https://fcm.googleapis.com/v1/projects/'.$credentials['project_id'].'/messages:send', [
                    'message' => array_filter([
                        'token' => $user->FCM_TOKEN,
                        'notification' => ['title' => $title, 'body' => $body],
                        // FCM data values must be strings; the app reads them when the user taps.
                        'data' => $data ? array_map('strval', $data) : null,
                    ]),
                ]);

            if ($response->failed()) {
                $this->log('error', 'FCM rejected the message', $context + [
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
                return;
            }

            $this->log('info', 'sent', $context + ['messageId' => $response->json('name')]);
        } catch (Throwable $exception) {
            // Push failure must not roll back a booking or payment transaction.
            $this->log('error', 'Firebase push failed', $context + ['message' => $exception->getMessage()]);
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
        $source = 'FIREBASE_SERVICE_ACCOUNT_JSON';

        if (! $json) {
            $path = config('services.firebase.service_account_path');
            $source = 'FIREBASE_SERVICE_ACCOUNT_PATH';
            if (! $path) {
                $this->log('error', 'credentials: neither FIREBASE_SERVICE_ACCOUNT_JSON nor FIREBASE_SERVICE_ACCOUNT_PATH is set (check Railway variables, then redeploy / php artisan config:clear)');
                return null;
            }
            if (! is_readable($path)) {
                $this->log('error', 'credentials: FIREBASE_SERVICE_ACCOUNT_PATH file not found or not readable', ['path' => $path]);
                return null;
            }
            $json = file_get_contents($path);
        }

        $credentials = json_decode(trim($json), true);
        if (! is_array($credentials)) {
            $this->log('error', 'credentials: '.$source.' is not valid JSON', [
                'jsonError' => json_last_error_msg(),
                'length' => strlen($json),
                'startsWith' => substr(trim($json), 0, 1),
                'endsWith' => substr(trim($json), -1),
            ]);
            return null;
        }

        $missing = array_values(array_diff(['project_id', 'client_email', 'private_key'], array_keys(array_filter($credentials))));
        if ($missing) {
            $this->log('error', 'credentials: '.$source.' is missing fields', ['missing' => $missing]);
            return null;
        }

        // A key pasted with literal "\n" instead of real line breaks cannot be used for signing.
        if (! str_contains($credentials['private_key'], "\n") && str_contains($credentials['private_key'], '\n')) {
            $this->log('warning', 'credentials: private_key had literal \\n sequences; converted to line breaks');
            $credentials['private_key'] = str_replace('\n', "\n", $credentials['private_key']);
        }

        return $credentials;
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

        if (! openssl_sign($header.'.'.$claims, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('private_key could not be used for signing: '.(openssl_error_string() ?: 'unknown OpenSSL error'));
        }
        $assertion = $header.'.'.$claims.'.'.$this->base64Url($signature);

        $response = Http::asForm()->post($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]);

        if ($response->failed() || ! $response->json('access_token')) {
            throw new RuntimeException('Google OAuth token request failed ('.$response->status().'): '.$response->body());
        }

        return $response->json('access_token');
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /** Never log the whole device token; the first and last characters are enough to compare. */
    private function shortToken(string $token): string
    {
        return substr($token, 0, 12).'...'.substr($token, -6);
    }

    /**
     * Writes to the normal Laravel log AND to stderr, so the line also shows
     * in Railway's deploy logs (Railway does not show storage/logs/laravel.log).
     */
    private function log(string $level, string $message, array $context = []): void
    {
        $message = '[PUSH] '.$message;
        Log::log($level, $message, $context);
        try {
            Log::channel('stderr')->log($level, $message, $context);
        } catch (Throwable) {
            // Logging must never break a request.
        }
    }
}
