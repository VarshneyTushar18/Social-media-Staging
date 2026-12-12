<?php

namespace Modules\AppWebsiteBuilder\Support;

use Closure;

final class WebsiteUrlInput
{
    public const HOST_PATTERN = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/';

    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $value) !== 1) {
            $value = 'https://'.ltrim($value, '/');
        }

        return rtrim($value, '/');
    }

    public static function normalizeHost(?string $value): string
    {
        return strtolower(rtrim(trim((string) $value), '.'));
    }

    public static function isValidHost(?string $host): bool
    {
        $host = strtolower((string) $host);

        return strlen($host) <= 253 && preg_match(self::HOST_PATTERN, $host) === 1;
    }

    public static function invalidMessage(): string
    {
        return __('Enter a valid website, for example yoursite.com.');
    }

    /**
     * @return array<int, mixed>
     */
    public static function rules(bool $required = true, int $max = 2048): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'max:'.$max,
            'url:http,https',
            self::hostRule(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field, int $max = 2048): array
    {
        return [
            $field.'.required' => __('Enter a website address.'),
            $field.'.url' => self::invalidMessage(),
            $field.'.max' => __('Website must be :max characters or fewer.', ['max' => $max]),
        ];
    }

    public static function hostRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            $host = (string) parse_url($value, PHP_URL_HOST);

            if (! self::isValidHost($host)) {
                $fail(self::invalidMessage());
            }
        };
    }
}
