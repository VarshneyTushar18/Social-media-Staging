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
        $loginUrl = route('login');
        $teamsUrl = route('portal.teams', ['team' => $this->team->id]);

        $message = (new MailMessage)
            ->subject(__('You have been added to :team', ['team' => $this->team->name]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name ?: $notifiable->username]))
            ->line(__(':inviter added you to the team workspace :team.', [
                'inviter' => $this->inviterName,
                'team' => $this->team->name,
            ]));

        if (trim($this->ownerMessage) !== '') {
            $message->line($this->ownerMessage);
        }

        $message
            ->line(__('Use these credentials to sign in:'))
            ->line(__('Email: :email', ['email' => $notifiable->email]))
            ->line(__('Password: :password', ['password' => $this->plainPassword]))
            ->action(__('Sign in'), $loginUrl)
            ->line(__('After signing in, open your team workspace:'))
            ->action(__('Open :team', ['team' => $this->team->name]), $teamsUrl);

        return $message;
    }
}