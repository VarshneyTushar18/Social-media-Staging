<?php

namespace App\Support;

final class DeferredOutboundMail
{
    public static function queueConnection(): string
    {
        $default = (string) config('queue.default', 'database');

        if (! in_array($default, ['sync', 'deferred'], true)) {
            return $default;
        }

        // Background spawns a separate PHP process so SMTP does not block the HTTP request (no worker required locally).
        if (config('queue.connections.background') !== null) {
            return 'background';
        }

        return 'database';
    }
}