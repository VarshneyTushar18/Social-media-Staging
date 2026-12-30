<?php

namespace App\Livewire\Auth;

use App\Concerns\PasswordValidationRules;
use App\Models\RegistrationPendingSignupRecord;
use App\Support\WelcomeEmailDispatcher;
use App\Support\NamedEntityInput;
use App\Support\RegistrationPendingSignup;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AdminUser\Actions\Fortify\CreateNewUser;
use Modules\AdminUser\Concerns\ProfileValidationRules;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AdminUser\Support\SignupAccountType;
use RuntimeException;

#[Title('Register')]
class RegisterPage extends Component
{
    use PasswordValidationRules;
    use ProfileValidationRules;

    public string $step = 'form';

    public string $name = '';

    public string $agency_name = '';

    public string $email = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $timezone = '';

    public bool $accept_terms = false;

    public string $captchaToken = '';

    public string $signup_account_type = SignupAccountType::Individual;

    public string $pendingToken = '';

    public string $verificationCode = '';

    public string $verificationCodeMessage = '';

    public string $maskedEmail = '';

    public int $codeExpiresAt = 0;

    public function mount(RegistrationPendingSignup $pendingSignup): void
    {
        abort_unless(auth_signup_enabled(), 404);

        $this->timezone = (string) config('app.timezone', 'UTC');

        if (! auth_activation_email_enabled()) {
            return;
        }

        $pending = $pendingSignup->activePending($this->email, $this->pendingToken);
        if ($pending === null) {
            return;
        }

        $this->pendingToken = $pending['token'];
        $this->codeExpiresAt = $pendingSignup->expiresAtTimestamp($pending['token']);
        $this->step = 'verify';
        $this->maskedEmail = RegistrationPendingSignup::maskEmail($pending['email']);
        $this->name = $pending['name'];
        $this->email = $pending['email'];
        $this->username = $pending['username'];
        $this->password = $pending['password'];
        $this->password_confirmation = $pending['password'];
        $this->timezone = $pending['timezone'] !== '' ? $pending['timezone'] : $this->timezone;
        $this->accept_terms = $pending['accept_terms'] === '1';
        $this->signup_account_type = $pending['signup_account_type'] !== ''
            ? $pending['signup_account_type']
            : $this->signup_account_type;
        $this->agency_name = (string) ($pending['agency_name'] ?? '');
    }

    public function updatedSignupAccountType(string $value): void
    {
        if ($value !== SignupAccountType::Agency) {
            $this->agency_name = '';
            $this->resetErrorBag('agency_name');
        }
    }

    public function register(CreateNewUser $creator, RegistrationPendingSignup $pendingSignup)
    {
        if ($this->signup_account_type === SignupAccountType::Agency) {
            $this->agency_name = NamedEntityInput::normalize($this->agency_name);
        }

        $validated = $this->validate($this->rules(), NamedEntityInput::messages('agency_name', __('Agency name'), 2, 100), [
            'accept_terms' => __('terms and conditions'),
            'agency_name' => __('Agency name'),
        ]);

        if (function_exists('captcha_enabled') && captcha_enabled()) {
            if (! captcha_verify_token(
                token: $this->captchaToken,
                host: request()->getHost(),
                ip: request()->ip(),
            )) {
                $this->addError('captchaToken', captcha_error_message());
                $this->captchaToken = '';
                $this->dispatch('captcha-reset');

                return null;
            }
        }

        $validated['username'] = strtolower($validated['username']);
        $validated['email'] = strtolower($validated['email']);
        $validated['accept_terms'] = $validated['accept_terms'] ? '1' : '0';

        if (auth_activation_email_enabled()) {
            try {
                $this->pendingToken = $pendingSignup->start($validated, (string) session()->getId());
            } catch (RuntimeException $exception) {
                $this->addError('email', $exception->getMessage());

                return null;
            }

            $this->codeExpiresAt = $pendingSignup->expiresAtTimestamp($this->pendingToken);
            $this->maskedEmail = RegistrationPendingSignup::maskEmail($validated['email']);
            $this->step = 'verify';
            $this->verificationCode = '';
            $this->verificationCodeMessage = '';
            session()->forget('status');

            return null;
        }

        return $this->finishRegistration($creator, $validated, emailAlreadyVerified: true);
    }

    public function updatedVerificationCode(string $value): void
    {
        if (strlen(preg_replace('/\D+/', '', $value) ?? '') < 6) {
            $this->resetErrorBag('verificationCode');
            $this->verificationCodeMessage = '';
        }
    }

    public function verifyRegistration(CreateNewUser $creator, RegistrationPendingSignup $pendingSignup)
    {
        $this->verificationCode = preg_replace('/\D+/', '', $this->verificationCode) ?? '';

        $this->validate([
            'verificationCode' => ['required', 'string', 'digits:6'],
        ], [
            'verificationCode.required' => __('Enter the 6-digit code from your email.'),
            'verificationCode.digits' => __('Enter all 6 digits of the code.'),
        ], [
            'verificationCode' => __('verification code'),
        ]);

        $token = trim($this->pendingToken);
        if ($token === '') {
            $pending = $pendingSignup->activePending($this->email, $token);
            $token = $pending['token'] ?? '';
            $this->pendingToken = $token;
        }

        $payload = $pendingSignup->verify(
            $token,
            $this->verificationCode,
            $this->email,
        );

        if ($payload === null) {
            $record = $token !== ''
                ? RegistrationPendingSignupRecord::query()->where('token', $token)->first()
                : null;
            if ($record === null && $this->email !== '') {
                $record = RegistrationPendingSignupRecord::query()
                    ->where('email', strtolower(trim($this->email)))
                    ->orderByDesc('id')
                    ->first();
            }

            $expired = $record === null
                || ($record->expires_at !== null && $record->expires_at->isPast());

            $this->verificationCodeMessage = $expired
                ? __('This code has expired. Use Resend code to get a new one.')
                : __('Invalid code.');

            $this->addError('verificationCode', $this->verificationCodeMessage);

            return null;
        }

        $verifiedToken = (string) ($payload['_pending_token'] ?? $token);
        unset($payload['_pending_token']);
        $payload['password_confirmation'] = (string) ($payload['password'] ?? '');

        try {
            $response = $this->finishRegistration($creator, $payload, emailAlreadyVerified: true);
        } catch (ValidationException $exception) {
            $this->verificationCodeMessage = __('Your code is correct, but we could not create the account: :reason Use Edit registration to fix it.', [
                'reason' => collect($exception->errors())->flatten()->first() ?? __('invalid details.'),
            ]);
            $this->addError('verificationCode', $this->verificationCodeMessage);

            return null;
        }

        $pendingSignup->discard($verifiedToken);

        return $response;
    }

    public function resendVerificationCode(RegistrationPendingSignup $pendingSignup): void
    {
        if ($this->step !== 'verify' || $this->pendingToken === '') {
            return;
        }

        $this->resetErrorBag('verificationCode');
        $this->verificationCodeMessage = '';

        try {
            $this->pendingToken = $pendingSignup->start([
                'name' => $this->name,
                'email' => strtolower($this->email),
                'username' => strtolower($this->username),
                'password' => $this->password,
                'timezone' => $this->timezone,
                'accept_terms' => $this->accept_terms ? '1' : '0',
                'signup_account_type' => $this->signup_account_type,
                'agency_name' => $this->signup_account_type === SignupAccountType::Agency
                    ? NamedEntityInput::normalize($this->agency_name)
                    : '',
            ], (string) session()->getId());
            $this->codeExpiresAt = $pendingSignup->expiresAtTimestamp($this->pendingToken);
            session()->flash('status', __('We emailed your code again to :email.', ['email' => $this->maskedEmail]));
        } catch (RuntimeException $exception) {
            $this->addError('verificationCode', $exception->getMessage());
        }
    }

    public function cancelVerification(): void
    {
        session()->forget(RegistrationPendingSignup::SESSION_TOKEN_KEY);
        $this->pendingToken = '';
        $this->verificationCode = '';
        $this->verificationCodeMessage = '';
        $this->step = 'form';
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function finishRegistration(CreateNewUser $creator, array $validated, bool $emailAlreadyVerified)
    {
        $user = $creator->create([
            ...$validated,
            'username' => strtolower((string) $validated['username']),
            'email' => strtolower((string) $validated['email']),
            'accept_terms' => ($validated['accept_terms'] ?? false) === '1' || ($validated['accept_terms'] ?? false) === true ? '1' : '0',
        ]);

        if ($emailAlreadyVerified || ! auth_activation_email_enabled()) {
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();
        }

        event(new Registered($user));

        WelcomeEmailDispatcher::sendAfterResponse($user);

        Auth::guard(config('fortify.guard'))->login($user);
        request()->session()->regenerate();

        session()->forget(RegistrationPendingSignup::SESSION_TOKEN_KEY);

        return redirect()->intended(app(AgencyOnboarding::class)->postAuthRedirectPath($user));
    }

    protected function rules(): array
    {
        return [
            ...$this->profileRules(),
            'timezone' => ['required', 'string', 'timezone:all', Rule::in(timezone_options())],
            'accept_terms' => ['accepted'],
            'password' => $this->passwordRules(),
            'password_confirmation' => ['required', 'string'],
            'signup_account_type' => ['required', 'string', Rule::in(SignupAccountType::values())],
            'agency_name' => [
                Rule::excludeIf(fn (): bool => $this->signup_account_type !== SignupAccountType::Agency),
                ...NamedEntityInput::rules(2, 100),
            ],
        ];
    }

    public function render(): View
    {
        return view(theme_view('livewire.auth.register-page', 'guest'));
    }
}