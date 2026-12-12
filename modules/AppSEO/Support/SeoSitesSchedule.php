<?php

namespace Modules\AppSEO\Support;

final class SeoSitesSchedule
{
    public static function timezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }

    public static function weeklyCheckDescription(): string
    {
        return __('Every Sunday at 06:00 (:timezone)', [
            'timezone' => self::timezone(),
        ]);
    }
}