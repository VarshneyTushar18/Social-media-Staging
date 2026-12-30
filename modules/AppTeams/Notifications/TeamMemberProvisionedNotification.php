<?php

namespace Modules\AppTeams\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\AdminUser\Models\Team;

class TeamMemberProvisionedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Team $team,
        protected string $plainPassword,
        protected string $ownerMessage,
        protected string $inviterName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $link = \Illuminate\Support\Facades\Route::has('portal.dashboard')
            ? route('portal.dashboard')
            : route('portal.teams', ['team' => $this->team->id]);
        $teamDisplayName = self::displayTeamNameForEmail((string) $this->team->name);

        return (new MailMessage)
            ->subject(__('You’ve been added to :team', ['team' => $teamDisplayName]))
            ->view('appteams::emails.team-member-provisioned', [
                'inviter' => $this->inviterName,
                'team' => $teamDisplayName,
                'email' => $notifiable->email,
                'password' => $this->plainPassword,
                'ownerMessage' => $this->ownerMessage,
                'link' => $link,
            ]);
    }

    public static function displayTeamNameForEmail(string $name): string
    {
        $decoded = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace("/['\x{2019}]s/u", '', $decoded) ?? $decoded;
    }
}