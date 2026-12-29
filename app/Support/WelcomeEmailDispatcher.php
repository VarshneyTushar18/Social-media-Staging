<?php

namespace App\Support;

use App\Jobs\SendWelcomeEmailJob;
use Modules\AdminUser\Models\User;

final class WelcomeEmailDispatcher
{
    public static function sendAfterResponse(User $user): void
    {
        if (! auth_welcome_email_enabled()) {
            return;
        }

        SendWelcomeEmailJob::dispatch((int) $user->id)
            ->onConnection(DeferredOutboundMail::queueConnection());
    }
}