<?php

namespace App\Support;

use App\Notifications\RegistrationEmailOtpNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

final class RegistrationPendingSignup
{
    private const CACHE_PREFIX = 'registration_pending:';

    private const TTL_SECONDS = 900;

    private const MAX_ATTEMPTS = 5;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function start(array $payload, string $sessionId): string
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));

        if ($email === '') {
            throw new RuntimeException(__('A valid email is required.'));
        }

        $sendKey = 'registration-otp-send:'.$sessionId.':'.$email;
        if (RateLimiter::tooManyAttempts($sendKey, 3)) {
            throw new RuntimeException(__('Too many codes sent. Please wait a few minutes and try again.'));
        }

        RateLimiter::hit($sendKey, 600);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = Str::random(48);

        $stored = [
            'otp_hash' => Hash::make($otp),
            'payload' => $this->preparePayloadForStorage($payload),
            'attempts' => 0,
            'session_id' => $sessionId,
        ];

        Cache::put(self::CACHE_PREFIX.$token, $stored, self::TTL_SECONDS);

        Notification::route('mail', $email)->notify(new RegistrationEmailOtpNotification($otp));

        return $token;
    }

  /**
     * @return array<string, mixed>|null
     */
    public function verify(string $token, string $code, string $sessionId): ?array
    {
        $token = trim($token);
        $code = preg_replace('/\D+/', '', trim($code)) ?? '';

        if ($token === '' || strlen($code) !== 6) {
            return null;
        }

        $key = self::CACHE_PREFIX.$token;
        /** @var array<string, mixed>|null $stored */
        $stored = Cache::get($key);

        if (! is_array($stored) || ($stored['session_id'] ?? '') !== $sessionId) {
            return null;
        }

        $attempts = (int) ($stored['attempts'] ?? 0) + 1;
        $stored['attempts'] = $attempts;
        Cache::put($key, $stored, self::TTL_SECONDS);

        if ($attempts > self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return null;
        }

        if (! Hash::check($code, (string) ($stored['otp_hash'] ?? ''))) {
            return null;
        }

        Cache::forget($key);

        return $this->restorePayloadFromStorage($stored['payload'] ?? []);
    }

    public function discard(string $token): void
    {
        if (trim($token) !== '') {
            Cache::forget(self::CACHE_PREFIX.trim($token));
        }
    }

    public static function maskEmail(string $email): string
    {
        $email = strtolower(trim($email));
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $local = (string) $local;
        $visible = mb_substr($local, 0, 1);
        $maskedLocal = $visible.str_repeat('*', max(1, min(4, mb_strlen($local) - 1)));

        return $maskedLocal.'@'.$domain;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function preparePayloadForStorage(array $payload): array
    {
        if (isset($payload['password'])) {
            $payload['password'] = encrypt((string) $payload['password']);
        }

        unset($payload['password_confirmation'], $payload['captchaToken']);

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function restorePayloadFromStorage(array $payload): array
    {
        if (isset($payload['password'])) {
            $payload['password'] = decrypt((string) $payload['password']);
        }

        return $payload;
    }
}