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
                <input
                    id="password"
                    wire:model.defer="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="{{ __('Password') }}"
                    class="flex h-11 w-full border px-4 text-sm font-medium shadow-[0_1px_2px_rgba(15,23,42,0.04)] outline-none transition duration-200 placeholder:font-normal placeholder:text-[var(--theme-input-placeholder)] focus:border-[var(--theme-accent)] focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                    style="border-radius: var(--theme-input-radius, 0.75rem); border-color: var(--theme-border-color); background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                >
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

        <label for="remember-1" class="group inline-flex cursor-pointer items-start gap-3">
            <input id="remember-1" type="checkbox" class="peer sr-only" wire:model.defer="remember" name="remember" value="1">

            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-[0.4rem] border border-slate-300 bg-white text-white shadow-[0_1px_2px_rgba(15,23,42,0.06)] transition-all duration-150 group-hover:border-[color:rgba(var(--theme-accent-rgb),0.45)] peer-checked:border-[color:var(--theme-accent)] peer-checked:bg-[color:var(--theme-accent)] peer-checked:text-white peer-checked:shadow-[0_0_0_3px_rgba(var(--theme-accent-rgb),0.14)] peer-checked:[&_svg]:opacity-100 dark:border-slate-700 dark:bg-slate-950">
                <svg viewBox="0 0 16 16" aria-hidden="true" class="h-3.5 w-3.5 opacity-0 transition-opacity duration-150" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2">
                    <path d="M3.5 8.5 6.5 11.5 12.5 4.5"></path>
                </svg>
            </span>

            <span class="min-w-0 pt-0.5">
                <span class="block text-sm font-medium text-slate-200" style="color: var(--theme-header-text-color);">{{ __('Remember me') }}</span>
            </span>
        </label>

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
