<?php

namespace App\Jobs;

use App\Notifications\WelcomeNewUserNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\AdminUser\Models\User;

class SendWelcomeEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public function __construct(public int $userId) {}

    public function handle(): void
    {
        if (! auth_welcome_email_enabled()) {
            return;
        }

        $account = User::query()->find($this->userId);

        if ($account) {
            $account->notify(new WelcomeNewUserNotification);
        }
    }
}