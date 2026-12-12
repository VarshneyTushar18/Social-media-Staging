<?php

namespace Modules\AppFiles\Http\Controllers\Concerns;

use Closure;

trait ValidatesPortalFileInput
{
    /**
     * @return array<int, mixed>
     */
    protected function folderNameRules(): array
    {
        return ['required', 'string', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/u'];
    }

    /**
     * @return array<string, string>
     */
    protected function folderNameMessages(string $field = 'name'): array
    {
        return [
            $field.'.required' => __('Enter a folder name.'),
            $field.'.max' => __('Folder name must be 255 characters or fewer.'),
            $field.'.not_regex' => __('Folder name contains invalid characters.'),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function remoteUrlRules(): array
    {
        return ['required', 'string', 'max:2048', 'url:http,https', $this->publicRemoteHostRule()];
    }

    /**
     * @return array<string, string>
     */
    protected function remoteUrlMessages(string $field = 'remote_url'): array
    {
        return [
            $field.'.required' => __('Enter a file URL.'),
            $field.'.url' => __('Enter a valid URL starting with http:// or https://.'),
            $field.'.max' => __('URL must be 2048 characters or fewer.'),
        ];
    }

    protected function publicRemoteHostRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            $host = strtolower(rtrim((string) parse_url(trim($value), PHP_URL_HOST), '.'));

            if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $host) !== 1) {
                $fail(__('Enter a valid public file URL, for example https://example.com/image.png.'));

                return;
            }

            $addresses = @gethostbynamel($host) ?: [];

            foreach ($addresses as $address) {
                if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    $fail(__('That URL is not allowed.'));

                    return;
                }
            }
        };
    }
}
