<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

class RegistrationEmailOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
        public int $expiresInMinutes = 10,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = WelcomeNewUserNotification::brandName();

        $viewData = [
            'appName' => $appName,
            'code' => $this->code,
            'expiresInMinutes' => max(1, $this->expiresInMinutes),
            'supportUrl' => $this->supportUrl(),
            'year' => now()->year,
        ];

        return (new MailMessage)
            ->subject(__('Your :app verification code', ['app' => $appName]))
            ->view('emails.registration-email-otp', $viewData)
            ->text('emails.registration-email-otp-plain', $viewData);
    }

    protected function supportUrl(): string
    {
        if (Route::has('guest.contact')) {
            return route('guest.contact');
        }

        $contactEmail = trim((string) config('mail.from.address', ''));

        return $contactEmail !== '' && str_contains($contactEmail, '@')
            ? 'mailto:'.$contactEmail
            : 'mailto:support@tech2globe.tech';
    }
}