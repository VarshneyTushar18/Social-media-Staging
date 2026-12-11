<?php

namespace Modules\AdminUser\Support;

final class SignupAccountType
{
    public const Individual = 'individual';

    public const Agency = 'agency';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return [
            self::Individual,
            self::Agency,
        ];
    }

    public static function isValid(?string $value): bool
    {
        return in_array($value, self::values(), true);
    }
}