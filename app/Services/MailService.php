<?php

namespace App\Services;

use App\Mail\UserVerificationMail;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class MailService
{
    /*
     * @TODO Need to implement notification logic
     */
    public function sendUserVerificationMail(object $data): void
    {
        try {
            Mail::to($data['email'])->send(new UserVerificationMail([
                'subject' => config('mail.subjects.user_verification_mail_subject'),
                'viewName' => 'user-verification-mail',
                'data' => $data,
            ]));
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
                'email' => $data['email'],
            ]);
        }
    }
}
