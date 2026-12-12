<?php

namespace App\Support;

use App\Models\RegistrationPendingSignupRecord;
use App\Notifications\RegistrationEmailOtpNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

final class RegistrationPendingSignup
{
    public const SESSION_TOKEN_KEY = 'registration_pending_token';

    public const TTL_SECONDS = 600;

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

        $existing = RegistrationPendingSignupRecord::query()
            ->where('email', $email)
            ->where('expires_at', '>', now()->addMinute())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->orderByDesc('id')
            ->first();

        $otp = $existing instanceof RegistrationPendingSignupRecord ? (string) ($existing->otp_encrypted ?? '') : '';

        if ($existing instanceof RegistrationPendingSignupRecord && preg_match('/^\d{6}$/', $otp) === 1) {
            $token = (string) $existing->token;
            $existing->forceFill([
                'payload' => $this->preparePayloadForStorage($payload),
            ])->save();

            RegistrationPendingSignupRecord::query()
                ->where('email', $email)
                ->where('id', '!=', $existing->id)
                ->delete();
        } else {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $token = Str::random(48);

            RegistrationPendingSignupRecord::query()
                ->where('email', $email)
                ->delete();

            RegistrationPendingSignupRecord::query()->create([
                'email' => $email,
                'token' => $token,
                'otp_hash' => Hash::make($otp),
                'otp_encrypted' => $otp,
                'payload' => $this->preparePayloadForStorage($payload),
                'attempts' => 0,
                'expires_at' => now()->addSeconds(self::TTL_SECONDS),
            ]);
        }

        session()->put(self::SESSION_TOKEN_KEY, $token);

        Notification::route('mail', $email)->notify(new RegistrationEmailOtpNotification($otp, $this->minutesLeft($token)));

        return $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function verify(string $token, string $code, string $email): ?array
    {
        $token = trim($token);
        $email = strtolower(trim($email));
        $code = preg_replace('/\D+/', '', trim($code)) ?? '';

        if (strlen($code) !== 6) {
            return null;
        }

        if ($token === '') {
            $token = (string) session(self::SESSION_TOKEN_KEY, '');
        }

        $record = null;
        if ($token !== '') {
            $record = RegistrationPendingSignupRecord::query()
                ->where('token', $token)
                ->first();
        }

        if (! $record instanceof RegistrationPendingSignupRecord && $email !== '') {
            $record = RegistrationPendingSignupRecord::query()
                ->where('email', $email)
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->first();
        }

        if (! $record instanceof RegistrationPendingSignupRecord) {
            return null;
        }

        if ($record->expires_at !== null && $record->expires_at->isPast()) {
            $record->delete();

            return null;
        }

        $attempts = (int) $record->attempts + 1;
        $record->forceFill(['attempts' => $attempts])->save();

        if ($attempts > self::MAX_ATTEMPTS) {
            $record->delete();
            session()->forget(self::SESSION_TOKEN_KEY);

            return null;
        }

        if (! Hash::check($code, (string) $record->otp_hash)) {
            return null;
        }

        $record->forceFill(['attempts' => 0])->save();

        return [
            ...$this->restorePayloadFromStorage($record->payload ?? []),
            '_pending_token' => (string) $record->token,
        ];
    }

    public function discard(string $token): void
    {
        $token = trim($token);
        if ($token === '') {
            $token = (string) session(self::SESSION_TOKEN_KEY, '');
        }

        if ($token === '') {
            return;
        }

        RegistrationPendingSignupRecord::query()
            ->where('token', $token)
            ->delete();

        session()->forget(self::SESSION_TOKEN_KEY);
    }

    /**
     * @return array{token: string, name: string, email: string, username: string, password: string, timezone: string, accept_terms: string, signup_account_type: string}|null
     */
    public function activePending(?string $email = null, ?string $token = null): ?array
    {
        $email = strtolower(trim((string) $email));
        $token = trim((string) ($token ?? session(self::SESSION_TOKEN_KEY, '')));

        $record = null;
        if ($token !== '') {
            $record = RegistrationPendingSignupRecord::query()
                ->where('token', $token)
                ->first();
        }

        if (! $record instanceof RegistrationPendingSignupRecord && $email !== '') {
            $record = RegistrationPendingSignupRecord::query()
                ->where('email', $email)
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->first();
        }

        if (! $record instanceof RegistrationPendingSignupRecord) {
            return null;
        }

        if ($record->expires_at !== null && $record->expires_at->isPast()) {
            $record->delete();

            return null;
        }

        $payload = $this->restorePayloadFromStorage($record->payload ?? []);

        return [
            'token' => (string) $record->token,
            'name' => (string) ($payload['name'] ?? ''),
            'email' => (string) ($payload['email'] ?? $record->email),
            'username' => (string) ($payload['username'] ?? ''),
            'password' => (string) ($payload['password'] ?? ''),
            'timezone' => (string) ($payload['timezone'] ?? ''),
            'accept_terms' => (string) ($payload['accept_terms'] ?? '0'),
            'signup_account_type' => (string) ($payload['signup_account_type'] ?? ''),
        ];
    }

    public function expiresAtTimestamp(string $token): int
    {
        $expiresAt = RegistrationPendingSignupRecord::query()
            ->where('token', trim($token))
            ->value('expires_at');

        return $expiresAt !== null ? \Illuminate\Support\Carbon::parse($expiresAt)->timestamp : 0;
    }

    private function minutesLeft(string $token): int
    {
        return max(1, (int) ceil(($this->expiresAtTimestamp($token) - now()->timestamp) / 60));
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