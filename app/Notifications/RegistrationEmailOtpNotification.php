<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationEmailOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your :app verification code', ['app' => config('app.name', 'Stackposts')]))
            ->greeting(__('Verify your email'))
            ->line(__('Use this code to finish creating your account. It expires in 15 minutes.'))
            ->line(__('Your code: :code', ['code' => $this->code]))
            ->line(__('If you did not try to sign up, you can ignore this email.'));
    }
}