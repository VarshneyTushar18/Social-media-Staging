@php
    $socialProviders = collect([
        [
            'key' => 'google',
            'label' => __('Continue with Google'),
            'icon' => '<svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>',
            'enabled' => (string) get_option('auth_google_login_status', '0') === '1'
                && filled((string) get_option('auth_google_login_client_id', ''))
                && filled((string) get_option('auth_google_login_client_secret', '')),
        ],
        [
            'key' => 'facebook',
            'label' => __('Continue with Facebook'),
            'icon' => '<i class="fa-brands fa-facebook-f text-[15px]" style="color:#1877F2;"></i>',
            'enabled' => (string) get_option('auth_facebook_login_status', '0') === '1'
                && filled((string) get_option('auth_facebook_login_app_id', ''))
                && filled((string) get_option('auth_facebook_login_app_secret', '')),
        ],
        [
            'key' => 'x',
            'label' => __('Continue with X'),
            'icon' => '<i class="fa-brands fa-x-twitter text-[15px]" style="color:#111827;"></i>',
            'enabled' => (string) get_option('auth_x_login_status', '0') === '1'
                && filled((string) get_option('auth_x_login_client_id', ''))
                && filled((string) get_option('auth_x_login_client_secret', '')),
        ],
    ])->where('enabled')->values();
@endphp

<div class="flex flex-col gap-6">
    <div class="space-y-2 text-center">
        <h1 class="text-2xl font-semibold tracking-tight text-white">{{ __('Log in to your account') }}</h1>
        <p class="text-sm text-white/72">{{ __('Enter your username or email and password below to log in') }}</p>
    </div>

    @if (session('status') && session('status') !== __('Language switched successfully.'))
        <div class="mb-5 rounded-2xl border px-4 py-3 text-sm font-medium" style="border-color: rgba(16, 185, 129, 0.22); background: rgba(16, 185, 129, 0.08); color: #6ee7b7;">
            {{ session('status') }}
        </div>
    @endif

    <form x-data class="flex flex-col gap-6" x-on:submit.prevent="$wire.login()">
        <div class="space-y-2.5">
            <label for="login" class="block text-sm font-medium" style="color: var(--theme-header-text-color);">{{ __('Username or email') }}</label>
            <input
                id="login"
                wire:model.defer="identifier"
                name="login"
                type="text"
                required
                autofocus
                autocomplete="username"
                placeholder="{{ __('Enter username or email') }}"
                class="flex h-11 w-full border px-4 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 placeholder:font-normal placeholder:text-[var(--theme-input-placeholder)] focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                style="border-radius: var(--theme-input-radius, 0.75rem); border-color: var(--theme-border-color); background-color: var(--theme-input-surface); color: var(--theme-input-text);"
            >
            @error('identifier')
                <div class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</div>
            @enderror
        </div>

        <div class="relative">
            <div class="space-y-2.5">
                <label for="password" class="block text-sm font-medium" style="color: var(--theme-header-text-color);">{{ __('Password') }}</label>
                <div class="relative" x-data="{ showPassword: false }">
                    <style>#password::-ms-reveal { display: none; }</style>
                    <input
                        id="password"
                        wire:model.defer="password"
                        name="password"
                        type="password"
                        x-bind:type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        autocapitalize="off"
                        spellcheck="false"
                        placeholder="{{ __('Password') }}"
                        class="flex h-11 w-full border px-4 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 placeholder:font-normal placeholder:text-[var(--theme-input-placeholder)] focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                        style="border-radius: var(--theme-input-radius, 0.75rem); border-color: var(--theme-border-color); background-color: var(--theme-input-surface); color: var(--theme-input-text); padding-inline-end: 3rem;"
                    >
                    <button
                        type="button"
                        class="cursor-pointer transition hover:opacity-80"
                        style="position: absolute; inset-block: 0; inset-inline-end: 0.25rem; width: 2.5rem; display: flex; align-items: center; justify-content: center; color: var(--theme-muted-text-color);"
                        x-on:mousedown.prevent
                        x-on:click="showPassword = ! showPassword"
                        aria-controls="password"
                        aria-label="{{ __('Show password') }}"
                        x-bind:aria-label="showPassword ? @js(__('Hide password')) : @js(__('Show password'))"
                        x-bind:title="showPassword ? @js(__('Hide password')) : @js(__('Show password'))"
                    >
                        <svg x-show="! showPassword" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg x-show="showPassword" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6"></path>
                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                            <path d="M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <div class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</div>
                @enderror
            </div>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="absolute top-0 end-0 text-sm font-medium transition hover:opacity-90" style="color: var(--theme-link-color);" onmouseover="this.style.color='var(--theme-link-hover-color)'" onmouseout="this.style.color='var(--theme-link-color)'" wire:navigate>
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        @if (function_exists('captcha_enabled') && captcha_enabled())
            @include(theme_view('livewire.auth.partials.captcha', 'guest'))
        @else
            @error('captchaToken')
                <div class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</div>
            @enderror
        @endif

        <div class="flex items-center justify-end">
            <button
                type="submit"
                class="inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap font-semibold tracking-[-0.01em] transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:ring-offset-2 focus:ring-offset-[#f4f6fb] disabled:pointer-events-none disabled:opacity-50 dark:focus:ring-offset-slate-950 border border-[var(--theme-accent)] bg-[var(--theme-accent)] text-white hover:opacity-95 shadow-[0_14px_28px_-18px_rgba(var(--theme-accent-rgb),0.35)] h-10 px-4.5 text-sm w-full"
                style="border-radius: var(--theme-button-radius, 0.75rem);"
                data-test="login-button"
                wire:loading.attr="disabled"
                wire:target="login"
            >
                <span wire:loading.remove wire:target="login">{{ __('Log in') }}</span>
                <span wire:loading wire:target="login">{{ __('Logging in...') }}</span>
            </button>
        </div>
    </form>

    @if ($socialProviders->isNotEmpty())
        <div class="space-y-4">
            <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">
                <span class="h-px flex-1" style="background: rgba(var(--theme-border-color-rgb), 0.55);"></span>
                <span>{{ __('Or continue with') }}</span>
                <span class="h-px flex-1" style="background: rgba(var(--theme-border-color-rgb), 0.55);"></span>
            </div>

            <div class="grid w-full gap-3 grid-cols-1">
                @foreach ($socialProviders as $provider)
                    <a
                        href="{{ url('auth/login/'.$provider['key']) }}"
                        class="inline-flex h-11 w-full items-center justify-center gap-3 border px-4 text-sm font-semibold tracking-[-0.01em] whitespace-nowrap transition duration-200 hover:border-[color:rgba(var(--theme-accent-rgb),0.45)] hover:bg-[color:rgba(var(--theme-accent-rgb),0.06)]"
                        style="border-radius: var(--theme-input-radius, 0.75rem); border-color: var(--theme-border-color); background: var(--theme-input-surface); color: var(--theme-header-text-color);"
                    >
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white shadow-[0_1px_2px_rgba(15,23,42,0.12)] ring-1 ring-black/5">
                            {!! $provider['icon'] !!}
                        </span>
                        <span>{{ $provider['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if (auth_signup_enabled() && Route::has('register'))
        <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-white/70">
            <span>{{ __("Don't have an account?") }}</span>
            <a href="{{ route('register') }}" class="font-medium transition hover:opacity-90" style="color: var(--theme-link-color);" onmouseover="this.style.color='var(--theme-link-hover-color)'" onmouseout="this.style.color='var(--theme-link-color)'" wire:navigate>{{ __('Sign up') }}</a>
        </div>
    @endif
</div>
