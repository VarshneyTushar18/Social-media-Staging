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

                <form wire:submit.prevent="verifyRegistration" onsubmit="return false;" class="flex flex-col gap-4 px-6 py-6 sm:px-8">
                    <x-ui.input
                        wire:model="verificationCode"
                        name="verificationCode"
                        :label="__('Verification code')"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        required
                        autofocus
                        :placeholder="__('000000')"
                        :error="$errors->first('verificationCode')"
                    />
                    <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="verifyRegistration">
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
