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
                <h1 class="text-4xl font-semibold tracking-[-0.05em] text-white">{{ __('Create your account') }}</h1>
                <p class="mx-auto max-w-2xl text-base leading-8 text-white/60">
                    {{ __('Create your account and launch a cleaner publishing workflow for marketing and support.') }}
                </p>
            </div>
        </div>

        @if (session('status') && session('status') !== __('Language switched successfully.'))
            <p class="text-center text-sm font-medium text-emerald-600">{{ session('status') }}</p>
        @endif

        <form wire:submit.prevent="register" class="flex flex-col gap-6">
            <div class="space-y-3">
                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('I am signing up as') }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        class="cursor-pointer rounded-2xl border px-4 py-4 transition"
                        style="border-color: {{ $signup_account_type === 'individual' ? 'rgba(var(--theme-accent-rgb), 0.55)' : 'rgba(var(--theme-border-color-rgb), 0.55)' }}; background: {{ $signup_account_type === 'individual' ? 'rgba(var(--theme-accent-rgb), 0.08)' : 'rgba(var(--theme-surface-overlay-rgb), 0.35)' }};"
                    >
                        <input type="radio" class="sr-only" name="signup_account_type" value="individual" wire:model.live="signup_account_type">
                        <span class="block text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Individual') }}</span>
                        <span class="mt-1 block text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('Personal brand, freelancer, or solo marketer') }}</span>
                    </label>
                    <label
                        class="cursor-pointer rounded-2xl border px-4 py-4 transition"
                        style="border-color: {{ $signup_account_type === 'agency' ? 'rgba(var(--theme-accent-rgb), 0.55)' : 'rgba(var(--theme-border-color-rgb), 0.55)' }}; background: {{ $signup_account_type === 'agency' ? 'rgba(var(--theme-accent-rgb), 0.08)' : 'rgba(var(--theme-surface-overlay-rgb), 0.35)' }};"
                    >
                        <input type="radio" class="sr-only" name="signup_account_type" value="agency" wire:model.live="signup_account_type">
                        <span class="block text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Agency') }}</span>
                        <span class="mt-1 block text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('Client workspaces, teams, and multi-project delivery') }}</span>
                    </label>
                </div>
                @if ($errors->first('signup_account_type'))
                    <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $errors->first('signup_account_type') }}</p>
                @endif
            </div>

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

            <div class="pt-1">
                <x-ui.button type="submit" class="w-full" data-test="register-user-button" wire:loading.attr="disabled" wire:target="register">
                    <span wire:loading.remove wire:target="register">{{ __('Sign Up') }}</span>
                    <span wire:loading wire:target="register">{{ __('Creating account...') }}</span>
                </x-ui.button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-white/70">
            <span>{{ __('Already have an account?') }}</span>
            <a href="{{ route('login') }}" class="font-semibold transition hover:opacity-90" style="color: var(--theme-link-color);" onmouseover="this.style.color='var(--theme-link-hover-color)'" onmouseout="this.style.color='var(--theme-link-color)'" wire:navigate>{{ __('Sign in') }}</a>
        </div>
    </div>
</div>
