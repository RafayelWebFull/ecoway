<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class VerifyEmailNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct($registrationUserData)
    {
        $this->registrationUserData = $registrationUserData;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(config('mail.subjects.user_verification_mail_subject'))
            ->view('mail.user-verification-mail',
                [
                    'user' => $notifiable,
                    'password' => $this->registrationUserData['password'],
                    'finance_password' => $this->registrationUserData['finance_password'],
                ]
            );
    }
}
