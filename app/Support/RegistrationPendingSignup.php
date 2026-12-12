<?php

namespace App\Support;

use App\Notifications\RegistrationEmailOtpNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

final class RegistrationPendingSignup
{
    public const SESSION_KEY = 'registration_pending_signup';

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
            'token' => $token,
            'otp_hash' => Hash::make($otp),
            'payload' => $this->preparePayloadForStorage($payload),
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::TTL_SECONDS)->timestamp,
        ];

        session()->put(self::SESSION_KEY, $stored);

        Notification::route('mail', $email)->notify(new RegistrationEmailOtpNotification($otp));

        return $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function verify(string $token, string $code, string $sessionId): ?array
    {
        unset($sessionId);

        $token = trim($token);
        $code = preg_replace('/\D+/', '', trim($code)) ?? '';

        if ($token === '' || strlen($code) !== 6) {
            return null;
        }

        /** @var array<string, mixed>|null $stored */
        $stored = session()->get(self::SESSION_KEY);

        if (! is_array($stored) || ($stored['token'] ?? '') !== $token) {
            return null;
        }

        if (now()->timestamp > (int) ($stored['expires_at'] ?? 0)) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        $attempts = (int) ($stored['attempts'] ?? 0) + 1;
        $stored['attempts'] = $attempts;
        session()->put(self::SESSION_KEY, $stored);

        if ($attempts > self::MAX_ATTEMPTS) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        if (! Hash::check($code, (string) ($stored['otp_hash'] ?? ''))) {
            return null;
        }

        session()->forget(self::SESSION_KEY);

        return $this->restorePayloadFromStorage($stored['payload'] ?? []);
    }

    public function discard(string $token): void
    {
        $token = trim($token);
        if ($token === '') {
            return;
        }

        /** @var array<string, mixed>|null $stored */
        $stored = session()->get(self::SESSION_KEY);

        if (! is_array($stored) || ($stored['token'] ?? '') !== $token) {
            return;
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return array{name: string, email: string, username: string, password: string, timezone: string, accept_terms: string, signup_account_type: string}|null
     */
    public function activePendingForSession(): ?array
    {
        /** @var array<string, mixed>|null $stored */
        $stored = session()->get(self::SESSION_KEY);

        if (! is_array($stored) || ($stored['token'] ?? '') === '') {
            return null;
        }

        if (now()->timestamp > (int) ($stored['expires_at'] ?? 0)) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        $payload = $this->restorePayloadFromStorage($stored['payload'] ?? []);

        return [
            'token' => (string) $stored['token'],
            'name' => (string) ($payload['name'] ?? ''),
            'email' => (string) ($payload['email'] ?? ''),
            'username' => (string) ($payload['username'] ?? ''),
            'password' => (string) ($payload['password'] ?? ''),
            'timezone' => (string) ($payload['timezone'] ?? ''),
            'accept_terms' => (string) ($payload['accept_terms'] ?? '0'),
            'signup_account_type' => (string) ($payload['signup_account_type'] ?? ''),
        ];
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