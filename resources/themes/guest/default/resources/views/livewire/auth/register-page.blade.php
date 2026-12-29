@php
    $selectedTimezone = (string) $timezone;
@endphp

<div class="mx-auto w-full max-w-3xl">
    <div class="flex flex-col gap-6">
        <div class="space-y-4 text-center">
            <span class="inline-flex items-center rounded-full border border-white/10 bg-white/[0.03] px-4 py-2 text-xs font-semibold uppercase tracking-[0.24em] text-violet-200">
                {{ __('Create workspace') }}
            </span>
            <div class="space-y-3">
                @if ($step === 'verify')
                    <h1 class="text-4xl font-semibold tracking-[-0.05em] text-white">{{ __('Verify your email') }}</h1>
                    <p class="mx-auto max-w-xl text-base leading-8 text-white/60">
                        {{ __('Enter the code we sent to complete your registration.') }}
                    </p>
                @else
                    <h1 class="text-4xl font-semibold tracking-[-0.05em] text-white">{{ __('Create your account') }}</h1>
                    <p class="mx-auto max-w-2xl text-base leading-8 text-white/60">
                        {{ __('Verify your email, then set up your workspace — the same plan, project, and agent steps for freelancers and agencies.') }}
                    </p>
                @endif
            </div>
        </div>

        @if ($step !== 'verify' && session('status') && session('status') !== __('Language switched successfully.'))
            <p class="text-center text-sm font-medium text-emerald-400">{{ session('status') }}</p>
        @endif

        @if ($step === 'verify')
            <div class="overflow-hidden rounded-2xl border border-white/10 bg-white/[0.04] shadow-[0_24px_48px_-32px_rgba(0,0,0,0.8)]">
                <div class="border-b border-white/10 px-6 py-8 text-center sm:px-8">
                    <span
                        class="mx-auto mb-4 inline-flex h-14 w-14 items-center justify-center rounded-2xl border border-white/10 bg-violet-500/15 text-violet-200"
                        aria-hidden="true"
                    >
                        <i class="fa-solid fa-envelope-open-text text-xl"></i>
                    </span>
                    <p class="text-sm font-medium text-white/90">
                        {{ __('Code sent to') }}
                        <span class="font-semibold text-white">{{ $maskedEmail }}</span>
                    </p>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-white/55">
                        {{ __('Check your inbox and spam folder.') }}
                    </p>
                    <div
                        wire:key="otp-timer-{{ $codeExpiresAt }}"
                        x-data="{
                            left: {{ max(0, $codeExpiresAt - now()->timestamp) }},
                            end: 0,
                            init() {
                                this.end = Date.now() + this.left * 1000;
                                const tick = () => { this.left = Math.max(0, Math.round((this.end - Date.now()) / 1000)); };
                                const timer = setInterval(() => { tick(); if (this.left === 0) clearInterval(timer); }, 1000);
                            },
                            get label() {
                                const m = Math.floor(this.left / 60);
                                const s = String(this.left % 60).padStart(2, '0');
                                return m + ':' + s;
                            },
                        }"
                        class="mt-4"
                    >
                        <p
                            x-show="left > 0"
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold"
                            :class="left <= 60 ? 'border-amber-400/40 bg-amber-500/10 text-amber-300' : 'border-white/10 bg-white/[0.04] text-white/70'"
                        >
                            <i class="fa-regular fa-clock"></i>
                            <span>{{ __('Code expires in') }} <span class="tabular-nums" x-text="label"></span></span>
                        </p>
                        <p
                            x-show="left === 0"
                            x-cloak
                            class="inline-flex items-center gap-2 rounded-full border border-red-400/40 bg-red-500/10 px-3 py-1 text-xs font-semibold text-red-300"
                        >
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>{{ __('Code expired. Tap Resend code to get a new one.') }}</span>
                        </p>
                    </div>
                    @if (session('status'))
                        <p class="mt-4 inline-flex items-center rounded-full border border-emerald-400/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                            {{ session('status') }}
                        </p>
                    @endif
                </div>

                @php
                    $otpInitial = preg_replace('/\D+/', '', $verificationCode ?? '');
                @endphp
                <form
                    class="flex flex-col gap-4 px-6 py-6 sm:px-8"
                    x-on:submit.prevent="submitVerification(digits.join(''))"
                    wire:key="registration-otp-{{ $pendingToken }}-{{ $codeExpiresAt }}"
                    x-data="{
                        digits: ['', '', '', '', '', ''],
                        verificationCodeMessage: @entangle('verificationCodeMessage'),
                        verifying: false,
                        pasting: false,
                        otpHasError() {
                            return this.verificationCodeMessage !== '' && this.digits.join('').length === 6;
                        },
                        init() {
                            const seed = @js($otpInitial);
                            if (seed.length > 0) {
                                this.applyDigits(seed);
                            }
                        },
                        applyDigits(code) {
                            const six = String(code ?? '').replace(/\\D/g, '').slice(0, 6);
                            this.digits = Array.from({ length: 6 }, (_, i) => six[i] ?? '');
                            return six;
                        },
                        async submitVerification(code) {
                            if (code.length !== 6 || this.verifying) {
                                return;
                            }
                            this.verifying = true;
                            try {
                                await $wire.set('verificationCode', code);
                                await $wire.verifyRegistration();
                            } finally {
                                this.verifying = false;
                            }
                        },
                        clearVerificationMessage() {
                            if (this.verificationCodeMessage !== '') {
                                this.verificationCodeMessage = '';
                            }
                        },
                        fillFromString(raw) {
                            this.clearVerificationMessage();
                            this.pasting = true;
                            const six = this.applyDigits(raw);
                            this.$nextTick(() => {
                                const lastIdx = six.length === 6 ? 5 : Math.max(0, six.length - 1);
                                this.$refs['otp' + lastIdx]?.focus();
                                this.pasting = false;
                                $wire.set('verificationCode', six, false);
                            });
                        },
                        onInput(index, event) {
                            if (this.pasting) {
                                return;
                            }
                            this.clearVerificationMessage();
                            let value = (event.target.value || '').replace(/\\D/g, '');
                            if (value.length > 1) {
                                this.fillFromString(value);
                                return;
                            }
                            const digit = value.slice(-1);
                            this.digits = this.digits.map((d, i) => (i === index ? digit : d));
                            event.target.value = digit;
                            if (digit && index < 5) {
                                this.$refs['otp' + (index + 1)]?.focus();
                            }
                            $wire.set('verificationCode', this.digits.join(''), false);
                        },
                        onKeydown(index, event) {
                            if (event.key !== 'Backspace') { return; }
                            this.clearVerificationMessage();
                            if (this.digits[index]) {
                                this.digits = this.digits.map((d, i) => (i === index ? '' : d));
                                $wire.set('verificationCode', this.digits.join(''), false);
                                return;
                            }
                            if (index > 0) {
                                this.digits = this.digits.map((d, i) => (i === index - 1 ? '' : d));
                                this.$refs['otp' + (index - 1)]?.focus();
                                $wire.set('verificationCode', this.digits.join(''), false);
                            }
                        },
                        onPaste(event) {
                            event.preventDefault();
                            this.fillFromString(event.clipboardData?.getData('text') || '');
                        },
                    }"
                    x-on:paste.capture="onPaste($event)"
                >
                    <div>
                        <label class="mb-3 block text-center text-sm font-medium text-white/80">
                            {{ __('Verification code') }}
                        </label>
                        <div
                            wire:ignore
                            class="flex flex-wrap justify-center gap-2 sm:gap-2"
                            role="group"
                            aria-label="{{ __('Verification code') }}"
                        >
                            @foreach (range(0, 5) as $index)
                                <input
                                    x-ref="otp{{ $index }}"
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="{{ $index === 0 ? 6 : 1 }}"
                                    autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                                    aria-label="{{ __('Digit :n of 6', ['n' => $index + 1]) }}"
                                    @if ($index === 0) autofocus @endif
                                    class="h-11 w-10 shrink-0 rounded-lg border bg-violet-500/10 text-center text-xl font-bold tabular-nums text-white outline-none transition sm:h-[3.25rem] sm:w-12 sm:rounded-xl sm:text-2xl"
                                    x-bind:class="otpHasError()
                                        ? 'border-red-400/55 bg-red-500/10 ring-1 ring-red-400/25 focus:border-red-400/70 focus:ring-red-400/30'
                                        : 'border-white/15 focus:border-violet-400/60 focus:bg-violet-500/15 focus:ring-2 focus:ring-violet-400/25'"
                                    x-bind:value="digits[{{ $index }}]"
                                    x-on:input="onInput({{ $index }}, $event)"
                                    x-on:keydown="onKeydown({{ $index }}, $event)"
                                />
                            @endforeach
                        </div>
                        <div
                            class="mt-4 rounded-xl border border-red-400/35 bg-red-500/10 px-4 py-3 text-center"
                            role="alert"
                            x-show="otpHasError()"
                            x-cloak
                        >
                            <p class="text-sm font-semibold text-red-200" x-text="verificationCodeMessage"></p>
                            <p class="mt-1 text-xs text-red-200/80">{{ __('Try again or use Resend code below.') }}</p>
                        </div>
                    </div>
                    <x-ui.button
                        type="submit"
                        class="w-full"
                        wire:loading.attr="disabled"
                        wire:target="verifyRegistration"
                        x-bind:disabled="digits.join('').length < 6"
                    >
                        <span wire:loading.remove wire:target="verifyRegistration">{{ __('Verify and continue') }}</span>
                        <span wire:loading wire:target="verifyRegistration">{{ __('Verifying…') }}</span>
                    </x-ui.button>
                </form>

                <div class="flex flex-col gap-2 border-t border-white/10 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                    <x-ui.button type="button" variant="ghost" class="w-full sm:w-auto" wire:click="cancelVerification">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        {{ __('Edit registration') }}
                    </x-ui.button>
                    <x-ui.button type="button" variant="outline" class="w-full sm:w-auto" wire:click="resendVerificationCode" wire:loading.attr="disabled" wire:target="resendVerificationCode">
                        <span wire:loading.remove wire:target="resendVerificationCode">{{ __('Resend code') }}</span>
                        <span wire:loading wire:target="resendVerificationCode">{{ __('Sending…') }}</span>
                    </x-ui.button>
                </div>
            </div>
        @else
        <form wire:submit.prevent="register" onsubmit="return false;" class="flex flex-col gap-6">
            <div class="grid gap-5 md:grid-cols-2">
                <x-ui.input
                    class="md:col-span-2"
                    wire:model.defer="name"
                    name="name"
                    :label="__('Full Name')"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    :placeholder="__('Enter your full name')"
                    :error="$errors->first('name')"
                />

                @if ($signup_account_type === 'agency')
                    <x-ui.input
                        class="md:col-span-2"
                        wire:model.defer="agency_name"
                        name="agency_name"
                        :label="__('Agency name')"
                        type="text"
                        required
                        autocomplete="organization"
                        :placeholder="__('Enter your agency name')"
                        :error="$errors->first('agency_name')"
                    />
                @endif

                <x-ui.input
                    wire:model.defer="email"
                    name="email"
                    :label="__('Email Address')"
                    type="email"
                    required
                    autocomplete="email"
                    :placeholder="__('Enter your email address')"
                    :error="$errors->first('email')"
                />

                <x-ui.input
                    wire:model.defer="username"
                    name="username"
                    :label="__('Username')"
                    type="text"
                    required
                    autocomplete="username"
                    :placeholder="__('Choose a username')"
                    :error="$errors->first('username')"
                />

                <x-ui.input
                    wire:model.defer="password"
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Enter your password')"
                    :error="$errors->first('password')"
                />

                <x-ui.input
                    wire:model.defer="password_confirmation"
                    name="password_confirmation"
                    :label="__('Confirm Password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Confirm your password')"
                    :error="$errors->first('password_confirmation')"
                />

                <x-ui.timezone-select
                    class="md:col-span-2"
                    wire:model.defer="timezone"
                    name="timezone"
                    :label="__('Timezone')"
                    :error="$errors->first('timezone')"
                    :value="$selectedTimezone"
                    :placeholder="__('Select your timezone')"
                />
            </div>

            <x-ui.checkbox wire:model.defer="accept_terms" name="accept_terms" value="1" :checked="$accept_terms" labelClass="text-slate-200">
                {{ __('I agree to the') }}
                <a href="{{ route('guest.terms-of-use') }}" class="font-semibold transition hover:opacity-90" style="color: var(--theme-link-color);" onmouseover="this.style.color='var(--theme-link-hover-color)'" onmouseout="this.style.color='var(--theme-link-color)'" wire:navigate>{{ __('Terms & Conditions') }}</a>
                {{ __('and') }}
                <a href="{{ route('guest.privacy-policy') }}" class="font-semibold transition hover:opacity-90" style="color: var(--theme-link-color);" onmouseover="this.style.color='var(--theme-link-hover-color)'" onmouseout="this.style.color='var(--theme-link-color)'" wire:navigate>{{ __('Privacy Policy') }}</a>
            </x-ui.checkbox>
            @if ($errors->first('accept_terms'))
                <p class="-mt-3 text-sm font-medium" style="color: var(--theme-danger-color);">{{ $errors->first('accept_terms') }}</p>
            @endif

            @if (function_exists('captcha_enabled') && captcha_enabled())
                @include(theme_view('livewire.auth.partials.captcha', 'guest'))
            @endif

            <x-ui.select-menu
                wire:model.live="signup_account_type"
                name="signup_account_type"
                :label="__('Sign up as')"
                :value="$signup_account_type"
                :error="$errors->first('signup_account_type')"
                :options="[
                    [
                        'value' => 'individual',
                        'label' => __('Individual'),
                        'description' => __('Personal brand, freelancer, or solo marketer'),
                        'icon' => 'fa-solid fa-user',
                    ],
                    [
                        'value' => 'agency',
                        'label' => __('Agency'),
                        'description' => __('Client workspaces, teams, and multi-project delivery'),
                        'icon' => 'fa-solid fa-building',
                    ],
                ]"
            />

            <div class="pt-1">
                <x-ui.button type="submit" class="w-full" data-test="register-user-button" wire:loading.attr="disabled" wire:target="register">
                    <span wire:loading.remove wire:target="register">{{ __('Sign Up') }}</span>
                    <span wire:loading wire:target="register">{{ __('Creating account...') }}</span>
                </x-ui.button>
            </div>
        </form>
        @endif

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-white/70">
            <span>{{ __('Already have an account?') }}</span>
            <a href="{{ route('login') }}" class="font-semibold transition hover:opacity-90" style="color: var(--theme-link-color);" onmouseover="this.style.color='var(--theme-link-hover-color)'" onmouseout="this.style.color='var(--theme-link-color)'" wire:navigate>{{ __('Sign in') }}</a>
        </div>
    </div>
</div>
