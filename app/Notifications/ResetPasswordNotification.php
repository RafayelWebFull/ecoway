<?php

namespace App\Notifications;

use App\Repository\Eloquent\ForgotPasswordRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

final class ResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct($token)
    {
        $this->token = $token;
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
            ->view(
                'mail.user-reset-password-mail',
                ['user' => $notifiable, 'code' => $this->generatePasswordResetCode($notifiable)['code']]
            );
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }

    public function generatePasswordResetCode(object $notifiable): object
    {
        $repository = app(ForgotPasswordRepository::class);
        $data = [
            'email' => $notifiable->email,
            'code' => $this->generateUniqueCode(),
            'created_at' => Carbon::now(),
        ];

        return $repository->create($data);
    }

    public function generateUniqueCode(): int
    {
        $repository = app(ForgotPasswordRepository::class);
        $code = mt_rand(1000, 9999);
        if ($repository->isExistsCode($code)) {
            $this->generateUniqueCode();
        }

        return $code;
    }
}
