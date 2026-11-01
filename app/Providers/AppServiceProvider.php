<?php

namespace App\Providers;

use App\Services\GmailApiTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->app->useLangPath(base_path('resources/language'));

        // Railway's Hobby plan blocks SMTP, so on Railway mail goes through Brevo's HTTPS API (MAIL_MAILER=brevo).
        Mail::extend('brevo', fn () => (new BrevoTransportFactory)->create(
            new Dsn('brevo+api', 'default', config('services.brevo.key'))
        ));

        // Same reason: MAIL_MAILER=gmail sends through the Gmail API over HTTPS.
        Mail::extend('gmail', fn () => new GmailApiTransport(
            (string) config('services.gmail.client_id'),
            (string) config('services.gmail.client_secret'),
            (string) config('services.gmail.refresh_token'),
        ));
    }
}