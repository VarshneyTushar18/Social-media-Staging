<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;

class WelcomeNewUserNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected ?string $displayNameOverride = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $displayName = $this->displayNameOverride ?? ($notifiable instanceof User
            ? (string) ($notifiable->name ?: $notifiable->username ?: '')
            : '');

        return (new MailMessage)
            ->subject(__('Welcome to :app! Let\'s get started.', ['app' => self::brandName()]))
            ->view('emails.welcome-new-user', self::viewData($displayName));
    }

    public static function brandName(): string
    {
        $explicit = trim((string) config('mail.welcome_brand_name', ''));
        if ($explicit !== '') {
            return $explicit;
        }

        $websiteTitle = trim((string) app(OptionStore::class)->get('website_title', ''));
        if ($websiteTitle !== '') {
            return $websiteTitle;
        }

        $siteTitle = trim((string) config('site.title', ''));
        if ($siteTitle !== '') {
            return $siteTitle;
        }

        $appName = trim((string) config('app.name', ''));

        return $appName !== '' ? $appName : 'DigiERP';
    }

    /**
     * @return array<string, mixed>
     */
    public static function viewData(?string $displayName = null): array
    {
        $appName = self::brandName();

        return [
            'appName' => $appName,
            'displayName' => (string) ($displayName ?? ''),
            'dashboardUrl' => route('portal.dashboard'),
            'exploreUrl' => Route::has('home')
                ? route('home').'#capabilities'
                : url('/').'#capabilities',
            'privacyUrl' => Route::has('guest.privacy-policy')
                ? route('guest.privacy-policy')
                : url('/privacy-policy'),
            'termsUrl' => Route::has('guest.terms-of-use')
                ? route('guest.terms-of-use')
                : url('/terms-of-use'),
            'year' => now()->year,
        ];
    }
}