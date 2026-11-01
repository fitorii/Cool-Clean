<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Sends mail through the Gmail API over HTTPS (MAIL_MAILER=gmail).
 * Used on Railway, whose Hobby plan blocks SMTP. Needs GMAIL_CLIENT_ID,
 * GMAIL_CLIENT_SECRET and GMAIL_REFRESH_TOKEN for the sending Gmail account.
 */
class GmailApiTransport extends AbstractTransport
{
    public function __construct(
        private string $clientId,
        private string $clientSecret,
        private string $refreshToken,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $raw = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');

        $response = Http::withToken($this->accessToken())
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', ['raw' => $raw]);

        if ($response->failed()) {
            throw new RuntimeException('Gmail API send failed: '.$response->body());
        }
    }

    /** Google access tokens last an hour; keep one cached a little less than that. */
    private function accessToken(): string
    {
        return Cache::remember('gmail_api_access_token', 3300, function () {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException('Gmail token refresh failed: '.$response->body());
            }

            return $response->json('access_token');
        });
    }

    public function __toString(): string
    {
        return 'gmail+api://default';
    }
}
