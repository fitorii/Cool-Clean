<?php

namespace App\Services;

use App\Models\QueuedEmail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one row of the EMAIL_QUEUE table through the mail settings in .env
 * (MAIL_MAILER, MAIL_HOST, ...). A failure never throws: it is recorded on the
 * row and in storage/logs/laravel.log.
 */
class QueuedEmailSender
{
    public function sendOne(QueuedEmail $email): bool
    {
        try {
            Mail::html((string) $email->HTML_BODY, function ($message) use ($email) {
                $message->to($email->RECIPIENT)->subject($email->SUBJECT);
            });
            $email->forceFill([
                'STATUS' => 'SENT',
                'ATTEMPT_COUNT' => ((int) $email->ATTEMPT_COUNT) + 1,
                'LAST_ATTEMPT_AT' => now(),
                'SENT_AT' => now(),
            ])->save();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Email failed', ['to' => $email->RECIPIENT, 'message' => $exception->getMessage()]);
            try {
                $email->forceFill([
                    'STATUS' => 'FAILED',
                    'ATTEMPT_COUNT' => ((int) $email->ATTEMPT_COUNT) + 1,
                    'LAST_ATTEMPT_AT' => now(),
                ])->save();
            } catch (Throwable) {
                // Ignore: the log line above already explains the problem.
            }

            return false;
        }
    }
}